# Releasing Mirrora RTL Audit on WordPress.org

WordPress.org does not read from GitHub. Each plugin has its own SVN repository, and whatever is committed there is what users get. GitHub stays the place where development happens; SVN is only for publishing.

Run every command from the project folder (the one that contains `mirrora-rtl-audit.php`).

## One-time setup (after the approval email)

1. Install SVN. macOS no longer ships it:

   ```bash
   brew install subversion
   ```

2. Set an SVN password. It is not your WordPress.org login password. Go to your WordPress.org profile, then Account & Security, then "SVN password", and generate one. Keep it in your password manager.

3. Check out the plugin's SVN repository next to the project. It is created empty when the plugin is approved:

   ```bash
   svn checkout https://plugins.svn.wordpress.org/mirrora-rtl-audit ../mirrora-rtl-audit-svn
   ```

   You get three folders:

   - `trunk/`: the current plugin code.
   - `tags/`: one folder per released version (`tags/0.1.1/`).
   - `assets/`: banner, icon and screenshots for the listing page. These are not part of the plugin zip.

## First release (0.1.1)

1. Build the release and copy it into `trunk/`:

   ```bash
   bash bin/build-zip.sh
   rm -rf dist/unzipped && unzip -q dist/mirrora-rtl-audit.zip -d dist/unzipped
   rsync -a --delete dist/unzipped/mirrora-rtl-audit/ ../mirrora-rtl-audit-svn/trunk/
   ```

2. Copy the listing artwork into `assets/`:

   ```bash
   cp .wordpress-org/*.png ../mirrora-rtl-audit-svn/assets/
   ```

   The file names matter and are already right: `banner-772x250.png`, `banner-1544x500.png`, `icon-128x128.png`, `icon-256x256.png`, `screenshot-1.png`, `screenshot-2.png`. The screenshot numbers match the captions in `readme.txt`.

3. Tell SVN about the new files, mark the images as images (otherwise browsers download them instead of showing them), and create the version tag:

   ```bash
   cd ../mirrora-rtl-audit-svn
   svn add --force trunk assets
   svn propset svn:mime-type image/png assets/*.png
   svn copy trunk tags/0.1.1
   svn status
   ```

   `svn status` should list only additions (`A`). Nothing from `tests/`, `vendor/` or any dotfile should appear.

4. Publish:

   ```bash
   svn commit -m "Release 0.1.1" --username sunnysapartment
   ```

   It asks for the SVN password from the setup step. The listing at https://wordpress.org/plugins/mirrora-rtl-audit/ updates within a few minutes; search results can take longer.

## Every later release

1. Bump the version in three places, and add a changelog entry:

   - `mirrora-rtl-audit.php`: the `Version:` header and `RTLD_VERSION`.
   - `readme.txt`: `Stable tag:` and the `== Changelog ==` section.
   - `CHANGELOG.md`.

   `bin/build-zip.sh` refuses to build if the three version numbers disagree.

2. Run the checks, then commit, push and create the GitHub release as usual:

   ```bash
   php tests/run.php
   composer lint
   npx @wordpress/env run cli wp plugin check mirrora-rtl-audit
   ```

3. Publish to WordPress.org. Replace `X.Y.Z` with the new version:

   ```bash
   bash bin/build-zip.sh
   rm -rf dist/unzipped && unzip -q dist/mirrora-rtl-audit.zip -d dist/unzipped
   SRC="$PWD/dist/unzipped/mirrora-rtl-audit/"
   cd ../mirrora-rtl-audit-svn && svn update
   rsync -a --delete "$SRC" trunk/
   svn add --force trunk
   svn status | grep '^!' | awk '{print $2}' | xargs -I{} svn delete {}
   svn copy trunk tags/X.Y.Z
   svn status
   svn commit -m "Release X.Y.Z" --username sunnysapartment
   ```

   The `grep '^!'` line removes files from SVN that the new version no longer contains. It prints nothing when no file was removed.

## Changing only the listing

- New banner, icon or screenshots: copy them into `assets/`, run the `svn propset` line again for new files, and commit. No version bump is needed.
- Readme wording or "Tested up to": edit `readme.txt`, copy it into both `trunk/` and the current `tags/X.Y.Z/` folder, and commit. No version bump is needed.

## Things that go wrong

- **"Authorization failed"**: you used the login password. Use the SVN password, and the username in lower case.
- **The listing still shows the old version**: `Stable tag` in `trunk/readme.txt` must equal a folder that exists in `tags/`.
- **Images download instead of displaying**: the `svn:mime-type` property is missing. Run the `svn propset` line and commit again.
- **Never commit work in progress to SVN.** Every commit to `trunk` triggers a rebuild of the listing, and the Plugins Team asks authors to commit finished releases only.
