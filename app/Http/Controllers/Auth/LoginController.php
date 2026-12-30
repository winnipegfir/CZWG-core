<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AtcTraining\RosterMember;
use App\Models\Users\User;
use App\Models\Users\UserPreferences;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Vatsim\OAuth\SSO;

/**
 * Class LoginController.
 */
class LoginController extends Controller
{
    /**
     * Log the user out.
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function logout()
    {
        Auth::logout();

        return redirect('/');
    }

    /*
    Connect integration
    */
    public function connectLogin()
    {
        // Local development does not need VATSIM Connect. Use the local-only
        // Administrator helper so clicking "Login" while testing never leaves
        // the local site or depends on OAuth credentials.
        if (app()->environment('local')) {
            return redirect()->route('dev.admin.academy');
        }

        session()->forget('state');
        session()->forget('token');
        session()->put('state', $state = Str::random(40));

        $query = http_build_query([
            'client_id' => config('connect.client_id'),
            'redirect_uri' => config('connect.redirect'),
            'response_type' => 'code',
            'scope' => 'full_name vatsim_details email',
            'required_scopes' => 'vatsim_details',
            'state' => $state,
        ]);

        return redirect(config('connect.url').'/oauth/authorize?'.$query);
    }

    /**
     * @param  Request  $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function validateConnectLogin(Request $request)
    {
        //Written by Harrison Scott
        $http = new Client;
        try {
            $response = $http->post(config('connect.url').'/oauth/token', [
                'form_params' => [
                    'grant_type' => 'authorization_code',
                    'client_id' => config('connect.client_id'),
                    'client_secret' => config('connect.secret'),
                    'redirect_uri' => config('connect.redirect'),
                    'code' => $request->code,
                ],
            ]);
        } catch (ClientException $e) {
            return redirect()->route('index')->with('error-modal', $e->getResponse()->getBody());
        }
        session()->put('token', json_decode((string) $response->getBody(), true));
        try {
            $response = (new \GuzzleHttp\Client)->get(config('connect.url').'/api/user', [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer '.session()->get('token.access_token'),
                ],
            ]);
        } catch (ClientException $e) {
            return redirect()->back()->with('error-modal', $e->getResponse()->getBody());
        }
        $response = json_decode($response->getBody());
        if (! isset($response->data->cid)) {
            return redirect()->route('index')->with('error-modal', 'There was an error processing data from Connect (No CID)');
        }
        if (! isset($response->data->vatsim->rating)) {
            return redirect()->route('index')->with('error-modal', 'We cannot create an account without VATSIM details.');
        }
        $checkrating = RosterMember::where('cid', $response->data->cid)->first();
        if ($checkrating != null) {
            if ($checkrating->rating != $response->data->vatsim->rating->short) {
                $checkrating->rating_hours = 0;
                $checkrating->save();
            }
        }
        $checkUser = User::where('id', '=', $response->data->cid)->first();

        User::updateOrCreate(['id' => $response->data->cid], [
            'email' => isset($response->data->personal->email) ? $response->data->personal->email : 'no-reply@winnipegfir.ca',
            'fname' => isset($response->data->personal->name_first) ? utf8_decode($response->data->personal->name_first) : $response->data->cid,
            'lname' => isset($response->data->personal->name_last) ? $response->data->personal->name_last : $response->data->cid,
            'rating_id' => $response->data->vatsim->rating->id,
            'reg_date' => null,
        ]);

        $user = User::find($response->data->cid);

        if ($user->display_fname === null) {
            User::updateOrCreate(['id' => $response->data->cid], [
                'display_fname' => isset($response->data->personal->name_first) ? utf8_decode($response->data->personal->name_first) : $response->data->cid,
            ]);
        }

        if (! isset($response->data->personal->name_first)) {
            $user->display_cid_only = true;
        }
        $user->save();

        // A staff member may have added this CID to the training waitlist
        // before the person created a website account. Apply the same
        // Controller access rule on first login, while preserving higher roles.
        $user->ensureControllerAccessForActiveTraining();

        Auth::login($user, true);
        if (! UserPreferences::where('user_id', $user->id)->first()) {
            $prefs = new UserPreferences();
            $prefs->user_id = $user->id;
            $prefs->ui_mode = 'light';
            $prefs->save();
        }

        // A VATCAN roster sync may have prepared Academy access before this CID
        // ever created a website account. Claim that pending access on first login.
        // Keep authentication available during deployments even if Academy tables
        // have not been migrated yet or a sync record needs administrator review.
        if (\Illuminate\Support\Facades\Schema::hasTable('academy_vatcan_members')
            && \Illuminate\Support\Facades\Schema::hasTable('academy_enrollments')) {
            try {
                app(\App\Services\AcademyVatcanSyncService::class)->claimPendingForUser($user);

                // A CID added to the waitlist before creating a website account
                // receives the foundation pathway on first login.
                $waitlisted = \App\Models\AtcTraining\Student::where('user_id', $user->id)
                    ->where('status', '!=', 2)
                    ->whereNull('instructor_id')
                    ->exists();
                if ($waitlisted) {
                    app(\App\Services\AcademyVatcanSyncService::class)
                        ->assignWaitlistFoundationCourses($user);
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect('')->with('success', 'Logged in!');
    }
}
