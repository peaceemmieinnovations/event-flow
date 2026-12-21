# Soirra Google sign-in setup

Code is ready; it activates when env keys are set (button hides itself until then).

## 1. Google Cloud Console
1. Create/select a project (e.g. "Soirra").
2. APIs & Services → OAuth consent screen: External, app name **Soirra**,
   support email, logo, app domain, privacy policy
   `https://soirra.peaceemmieinnovations.com.ng/privacy`, terms
   `https://soirra.peaceemmieinnovations.com.ng/terms`.
3. Scopes: `openid`, `email`, `profile` only (non-sensitive, no verification video needed).
4. Credentials → Create OAuth client ID → Web application.
   - Authorized JavaScript origin: `https://soirra.peaceemmieinnovations.com.ng`
   - Authorized redirect URI: `https://soirra.peaceemmieinnovations.com.ng/auth/google/callback`
   - Add the temp domain too while testing, e.g.
     `https://soirra-app.livepetalintern.com.ng/auth/google/callback`
5. Publish the consent screen (In production).

## 2. Server env (never in chat/Git)
```
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://soirra.peaceemmieinnovations.com.ng/auth/google/callback
```
Then: `php artisan migrate && php artisan config:clear`

## Behaviour
- Verified Google email matching an existing account links Google to it.
- New users get an attendee account; forgot-password sets a password later.
- Unverified Google emails are refused.
