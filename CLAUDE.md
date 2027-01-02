# Joomla TeX Tools

Two Joomla plugins that render LaTeX, developed here together and released independently of each other:
- **JaTeX** (`plugins/content/jatex`): `{jatex}…{/jatex}` in articles, `{jatex options:inline}` within a sentence.
  Renderer: MathJax or KaTeX, local files or CDN. Namespace `SchuWeb\Plugin\Content\JaTeX`.
- **KaTeX** (`plugins/kunena/kunenatex`, element `kunenatex`): `[tex]…[/tex]` in the Kunena forum. The name is the
  plugin's, it renders with MathJax or the KaTeX library. Namespace `SchuWeb\Plugin\Kunena\KunenaTex`. Last release
  1.4.0 (Joomla 3).

Latest release 2.1.0 (JaTeX only, J4 + J5). Work in progress: **3.0.0** = both plugins for Joomla 5.4 + 6, J4 dropped.

## Repository layout

```
src/plugins/jatex/        content plugin (manifest jatex.xml, services/, src/Extension/, language/)
src/plugins/kunenatex/    Kunena plugin, same structure
src/media/plg_jatex/      js/css + joomla.asset.json; katex and mathjax are symlinks to the folders below
src/media/plg_kunenatex/  the same for the Kunena plugin
src/media/{mathjax,katex} the libraries, shared by both plugins; builder.xml copies them into the zips
builder.xml               Phing build, one target per plugin; called by dev/build.sh
update_jatex.xml, update/ update feeds (see "Branches & release")
changelog_*.xml           Joomla changelog feeds, one per plugin
dev/                      build.sh, libraries.mjs, setup-dev-container.sh, qa.sh (static checks), fixture.sh + fixture.sql / cleanup.sql (test data)
qa/                       PHPStan settings and baselines
```

## Compatibility rules (target: J5.4 + J6, PHP 8.1 – 8.5, Kunena 6.4 + 7.1)

Same rules as SchuWeb Sitemap (its `CLAUDE.md`):
- Only APIs that exist in all supported Joomla versions without the b/c plugins: no `J*` aliases (`JURI`), no
  `Factory::getDocument()` / `Factory::getDbo()`, prefer `$app->getIdentity()` / `$app->getInput()`.
  Scripts and styles through the WebAssetManager.
- Explicit nullable types, no dynamic properties.
- Installed sites update in place: a change of stored data (option names/values) needs its migration in the same commit.
- Code style: PSR-12, 4 spaces, docblock header (`@version sw.build.version`, copyright, GPL-3.0-or-later, author)
  and `\defined('_JEXEC') or die;` in every PHP file.
- Kunena: 6.4 on J5, 7.x on J6. Classes are namespaced (`Kunena\Forum\Libraries\…`), look them up in
  `<webroot>/libraries/kunena/src/`.

## Build placeholders

`sw.build.version` and `sw.build.date` are replaced by Phing. **Never replace them in the source.**
`__BUMP_VERSION__` goes into `@since` of new code and is replaced with the release version before a release.

## Dev environment (podman)

Folder: `~/projects/schuweb-extensions/tex-tools/` (`git/` = this repo, `container/dev/` = the stack, `packages/` =
build output). Compose file `container/dev/podman-compose.yml`, project name `tex-tools-dev`. Rootless podman, keep-id
mapping (same as sitemap-dev, needs the AppArmor override described there).
Containers are not always running: ask before starting them. `podman-compose up -d` / `down` in `container/dev`.

| Joomla | PHP | Kunena | Web | MariaDB (host) | Xdebug | Web root |
|--------|-----|--------|-----|----------------|--------|----------|
| 5.4.12 | 8.3 | 6.4.23 | http://localhost:43410 | 43411 | 9024 | `container/dev/j5/html` |
| 6.2.2  | 8.4 | 7.1.5  | http://localhost:43420 | 43421 | 9025 | `container/dev/j6/html` |

- Backend login `admin` / `jdevadminpw1` (dev only). DB `jdevdb`, `jdev` / `jdevpw`, prefix `jos_`:
  `mariadb -h127.0.0.1 -P43421 -ujdev -pjdevpw jdevdb`. Debug mode + maximum error reporting are on.
- The repo is mounted at `/Joomla-Tex-Tools`; plugins and media are symlinks into it, so edits are live. Re-create with
  `podman-compose exec -T --user www-data php-j6 /Joomla-Tex-Tools/dev/setup-dev-container.sh` (also registers the
  plugins the first time).
- Packages for installs are in `~/projects/schuweb-extensions/downloads/`, mounted read-only at `/downloads`. The Joomla
  CLI installer unpacks next to the zip, so copy it to `tmp/` first.

### Test data

`dev/fixture.sh [-c] [5|6]` (from the host, needs the running stack) applies `dev/fixture.sql` after `dev/cleanup.sql`;
`-c` only removes it. Ids 9000-9099, titles start with `TEX TEST`:
- Article 9000: block, inline, special characters, invalid TeX, `$…$`, `\(…\)`, prices with `$`.
- Article 9001: no formula. Must not load any TeX script while Joomla's cache is off (2.1.0 does).
- Forum 9001, topic 9000: `[tex]` with special characters, with BBCode and a smiley inside, with HTML (must stay text).

## kunenatex

- Kunena 7 dispatches `onKunenaBbcodeConstruct` with the named argument `this`, Kunena 6.4 with a positional one.
- The formulas come from visitors. Kunena escapes the text of the tag (verbatim), MathJax runs with `ui/safe`
  (`\style`, `\href`), KaTeX without `trust` and without shared macros. Check hostile formulas after library updates.
- Kunena parses messages also for mails and feeds, there is no HTML document then.

## Static checks

`dev/qa.sh` (podman, no running dev stack needed) calls the shared `dev/qa.sh` of SchuWeb Sitemap (`QA_CORE`, default
`~/Git/SchuWeb-Sitemap`) in its plugin mode. GitHub Actions runs the same on every push (`.github/workflows/qa.yml`).
- `lint` (PHP 8.1 – 8.5), `compat` (PHPCompatibility), `phpstan [5|6]` (level 3 + deprecation rules; Joomla 5 with
  Kunena 6.4, Joomla 6 with Kunena 7.1; the Kunena versions are pinned in `dev/qa.sh`).
- The baselines `qa/phpstan-baseline-j{5,6}.neon` are empty and stay empty.

## Libraries

MathJax, its fonts and KaTeX are pinned only in `package.json`. To update: change the versions there, then
`npm install --ignore-scripts && node dev/libraries.mjs`. It copies the files to `src/media/{mathjax,katex}` and writes
versions, CDN URLs and checksums into `joomla.asset.json` and the manifests. `mathjax-local.js` is copied from JaTeX. Never edit those by hand,
GitHub Actions checks it (`--check`).
- Local MathJax must not contact any other server. `mathjax-local.js` points it to the shipped fonts (the default is
  jsDelivr). Verify in a browser after every update.
- Only the CHTML output is shipped, the SVG output would add 10 MB of fonts.
- `mhchem`, `dsfont`, `bbm` and `bboldx` need their own font packages, same version as MathJax.

## JaTeX and the Joomla cache

Assets and script options have to be requested in `onContentPrepare`. Joomla stores them with the cached view or module;
on a cache hit the content plugins are not loaded, so no other event of this plugin runs. `onBeforeCompileHead` only adds
MathJax for formulas next to the article (title, modules) on uncached pages. With `caching` on, MathJax is therefore
loaded on every article page. Test changes with caching 0, 1 and 2, each with a second request.

## Kunena editors

Kunena 6.4 and 7.1 bring CKEditor 4 (default) and SCEditor, chosen in the template settings. `js/editor.js` adds the
button to both. Kunena itself has no preview of messages any more, so the button opens a dialog with its own preview.
SCEditor only starts after the template settings were saved once (Kunena needs `editorButtons` in `params.ini`).

## Branches & release

Same workflow as SchuWeb Sitemap: a branch per change off `main` (`feature/…`, `fix/…`), PR, then fast-forward into
`main` (`git push origin <branch>:main`), no GitHub merge buttons, signed commits with `--signoff`.
Fixed issues are named with `Closes #N` in the commit message and the PR, one keyword per issue. Issues and PRs belong to
the milestone of the version.

Which feed an installed version reads (checked in the released zips, the git tags differ):
- JaTeX 1.4.0 – 2.0.0: `update/jatex.xml` on **`master`**
- JaTeX 2.1.0: `update_jatex.xml` on `main`
- kunenatex: `update/katex.xml` on **`master`**

So a release updates the feeds on both branches. `master` is otherwise legacy and locked on GitHub; the owner has to
unlock it for the push. In the feeds: tags have no `v` prefix in the download URL, and `targetplatform` is a regular
expression matched against the start of the full version (`5\.[0-9]+`, not `5.0`).

### Independent releases

JaTeX and kunenatex have their own versions. A fix in one does not need a release of the other. A library update
(`src/media/{mathjax,katex}`) reaches both, so check whether both need a release.
- Milestones: `JaTeX X.Y.Z` and `KaTeX X.Y.Z`. A change for both goes to the JaTeX milestone.
- `__BUMP_VERSION__`: replace it only in the files of the plugin that is released.
- Build: `dev/build.sh jatex X.Y.Z` or `dev/build.sh kunenatex X.Y.Z` → `../packages/JoomTexApps/`. Without a version it
  is a test build (0.0.0), `all` builds both; delete the test zips afterwards.
- Tag and GitHub release: `jatex-X.Y.Z` or `kunenatex-X.Y.Z`, with only the zip of that plugin. Tags up to 2.1.0 have no
  prefix, their download links stay as they are.
- Only the feed and changelog of the released plugin change.

Released zips are archived in `~/Dokumente/SchuWebExt/releases/{jatex,katex}/`.
