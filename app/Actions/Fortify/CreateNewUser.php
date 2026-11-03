<?php

namespace App\Actions\Fortify;

use App\Actions\Demo\ProvisionSampleWorkspaces;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private ProvisionSampleWorkspaces $provisionSampleWorkspaces) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        // In the public demo every new account is a sandbox: it starts with
        // its own copy of the sample workspaces and is wiped by demo:reset.
        if (config('demo.enabled')) {
            $user->forceFill(['is_sandbox' => true])->save();
            $this->provisionSampleWorkspaces->handle($user);
        }

        return $user;
    }
}
