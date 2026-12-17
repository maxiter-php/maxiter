# Maxiter

Check the documentation here: <a href="https://maxiter-docs.vercel.app/">Maxiter Docs</a>

# IMPORTANT

Do not send the gui.html and bash.php files to your production environment! Run the production commands below before the deploy.

# New project checklist

1. Configure `env.ini` or `.env` (see `.env-example`). They are in `.gitignore`: never commit real passwords or tokens.
2. Generate a token for `BEARER_TOKEN`: `php -r "echo bin2hex(random_bytes(32));"`
3. Use a different `SESSION_NAME` in each project that shares the same domain (`localhost/a`, `localhost/b`).
4. For the login example, import `src/tables/users.sql` and `src/tables/logs.sql`.

# APIs

| Setting | Use |
|---|---|
| `API_SESSION` | `on` always starts a session, `auto` only for clients that already have the cookie, `off` for stateless APIs |
| `CORS_ALLOWED_ORIGINS` | Comma separated origins allowed to call the API from the browser. Default: `*` |
| `CORS_ALLOW_CREDENTIALS` | `true` to accept cookies from the listed origins |

- Protect the routes with a middleware: `ApiModel::get('/auth/me', array('MyController', 'me'), 'BearerAuthorizationMiddleware');`
- Route parameters arrive decoded and unescaped. Use bind parameters in SQL and `TreatModel::escape()` when printing HTML.
- In slow actions, call `maxiter_release_session()` after the last change in `$_SESSION`.

# Classic controllers

`SecureRequestModel` blocks requests from other sites, but it is not authentication. Every action that needs a logged user must check it:

```php
if (!AuthModel::verify(null, "admin")) {
    ResponseModel::json(false, "Unauthorized", 401);
}
```

Login with `TreatModel::verifyPassword()` and `AuthModel::login()`, as in `app/controllers/UsersController.php`.

# Production

```bash
php maxiter config prod      # checklist
php maxiter deltoprod -c     # preview
php maxiter deltoprod -f     # moves development files to _non-prod-files (undo with -r)
```

- `deltoprod` also removes `env.ini`/`.env`: create the production one in the server, with `ENVIRONMENT="production"` and `APP_HOST`.
- Do not upload `_non-prod-files/`.
- Enable OPcache in the server `php.ini` (`zend_extension=opcache` and `opcache.enable=1`). It is the biggest performance gain available. The Docker image already enables it.
- Nginx does not read `.htaccess`: replicate its blocking rules in the server configuration.

# Publishing a framework release

Update `version.json` and run `php maxiter manifest`. `php maxiter update` refuses files that do not match `manifest.json`.
