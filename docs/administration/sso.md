# Single Sign-On (OIDC)

Railsky can authenticate users through any OpenID Connect identity provider
(Microsoft Entra ID, Keycloak, Okta, Authentik, Google, …). SSO is an optional
global feature (`sso`) and is configured entirely in the admin UI — no `.env` entries needed.

## Setup

1. **Settings → Modules & Features**: enable *Single Sign-On (OIDC)*.
2. **Settings → Single Sign-On**: enter
   - *Issuer URL* (the base URL that serves `/.well-known/openid-configuration`),
   - *Client ID* and *Client secret* (stored encrypted),
   - *Scopes* (default `openid profile email`) and an optional button label.
3. At the identity provider, register the redirect URI shown on that page
   (`<APP_URL>/auth/sso/callback`), as a confidential client using the authorization code flow.
4. Use **Test connection** to verify that the discovery document can be fetched.

The SSO button then appears below the password form on the login page.

## Behaviour

- **No automatic user creation.** On the first SSO login, the identity is linked to an existing,
  active Railsky user with the same (verified) e-mail address. Unknown e-mails, unverified
  e-mails and deactivated users are rejected. Roles and permissions stay managed in Railsky.
- **MFA** is delegated to the identity provider; Railsky's own second-factor prompt (authenticator app / e-mail code) only appears in the password login and is skipped for SSO logins.
- **Audit log:** `sso_login`, `sso_login_unknown_user` and `sso_login_inactive_user` events are recorded.
- **Password login** can be disabled via *Allow password login*. The password form is then hidden;
  emergency access remains available at `/login?local=1`.
- Changing a user's e-mail at the identity provider does not break the link — it is bound to the
  stable `sub` claim after the first login.

## Limitations

- OIDC only (no SAML). The ID token is not validated separately; user data is read from the
  userinfo endpoint over TLS using the access token obtained via the back channel.
