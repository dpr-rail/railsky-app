# Optional extension packages

Railsky's core is fully functional on its own — no extension package is required to install,
run, or use any of the modules described in [Modules & Features](administration/modules-and-features.md).
A small number of specialised, separately-licensed extension packages exist for niche
functionality that isn't part of the open-source core. See [Extension points](extension-points.md)
for the (deliberately generic) hooks these packages attach to.

Extension packages are **never** referenced from this repository's `composer.json` — installing
one is entirely opt-in and requires access credentials issued to your specific installation.

## Getting access

Contact the Railsky team with your installation details. Once your license is confirmed, you'll
be given access to the package's private Git repository via one of:

- **A GitHub collaborator invitation** to your own GitHub account (the common case for a single
  install managed by hand). Accept the invite, then authenticate Composer with a
  [Personal Access Token](https://github.com/settings/tokens) scoped to that repository:
  ```bash
  composer config --global --auth github-oauth.github.com <your-token>
  ```
  (or set the `COMPOSER_AUTH` environment variable with the equivalent JSON — see the
  [Composer authentication docs](https://getcomposer.org/doc/articles/authentication-for-private-packages.md)).
- **A read-only SSH deploy key**, issued for servers/CI pipelines that shouldn't need a personal
  GitHub login. Install the provided private key on the server that will run `composer install`.

Access can be revoked at any time (removing the collaborator, or deleting the deploy key), which
prevents future `composer install`/`update` runs from succeeding — it does not retroactively
remove code already checked out on a server.

## Installing a package

Once you have access, add the private repository and require the package (replace `<repo-url>`
and `<package>` with the values you were given):

```bash
composer config repositories.<name> vcs <repo-url>
composer require <package>
php artisan migrate
```

After migrating, the corresponding toggle appears on the **Module & Features** settings page
(`/module-settings`) — enable it there. No further configuration is needed; the package's own
service provider handles everything else.

## Removing a package

```bash
composer remove <package>
```

Disable the corresponding toggle on **Module & Features** first if you want its data deleted via
the page's "Danger zone" — removing the package alone does not delete any data it created.
