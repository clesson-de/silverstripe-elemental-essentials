# Elemental Essentials

Essential content blocks for **Silverstripe 6** and **Elemental 6**:

- **Text/Media:** rich text, optionally accompanied by an image, video or audio file; media left, right, above or below.
- **Image:** one image, optionally opening the original image in a modal.
- **Video:** native controls, muted decorative playback, or a clickable preview opening a video modal.
- **Page list:** lists the child or sibling pages of the current or a selected page, with filters, sort order and selectable themes.

The module uses Silverstripe-managed files, responsive scoped CSS and native HTML dialogs. It does not require Bootstrap, jQuery or external media providers.

CMS labels and frontend texts are available in English, German, French, Italian, Dutch and Spanish.

## Installation

```bash
composer require clesson-de/silverstripe-elemental-essentials
composer vendor-expose
vendor/bin/sake dev/build --flush
```

Alternatively, run `/dev/build?flush=all` in your development environment.

Elemental must already be enabled for the relevant page types. This module does **not** change page extensions or existing allowed-element restrictions. If your project restricts available blocks, add these classes to its existing `allowed_elements` configuration:

```yaml
Page:
  allowed_elements:
    - Clesson\ElementalEssentials\Elements\TextMediaElement
    - Clesson\ElementalEssentials\Elements\ImageElement
    - Clesson\ElementalEssentials\Elements\VideoElement
    - Clesson\ElementalEssentials\Elements\PageListElement
```

The compiled frontend files ship with the package and are loaded only when an Essentials element renders.

## Editor guide

Add an element through the usual Elemental block picker. The initial empty block is saved automatically by Elemental; **subsequent saves and all publication require complete content**.

| Block | Required content | Options |
| --- | --- | --- |
| Text/Media | Text; matching file if a media type is selected | Text only by default; media position defaults to right. Video/audio use native controls. |
| Image | Image | Alternative text; original-image modal disabled by default. |
| Video | Video; preview image additionally required for modal mode | Native controls by default; decorative or modal presentation. Preview images are optional for inline modes. |
| Page list | A page from the site tree when "Selected page" is the starting page | Starting page current or selected; child or sibling pages; include the starting page (siblings only); page types, menu pages only, maximum number, skip the first pages; sort by site tree order, title, creation date, last change or random, ascending or descending; theme list, cards or compact links; summary and preview image on or off. |

Text/Media shows all media selectors for compatibility with Elemental inline editing. Only the selected kind is displayed; other selections remain stored. Attached files are owned for publication, including retained selections. Remove unused selections when they should not be published.

Allowed image formats: JPG/JPEG, PNG, GIF and WebP. Video: MP4, WebM and OGV. Audio: MP3, M4A, OGG and WAV. Your project's upload policy may restrict these further. The module validates existing files, extensions and MIME categories; it does not transcode media. **Actual browser support also depends on the codec**. H.264 MP4 and MP3 are common broadly supported choices.

Use meaningful image alternative text; leave it empty only for decorative images. Supply equivalent text for important audio/video content. The module does not provide caption upload, transcripts or transcoding and does not guarantee accessibility of editorial media.

Decorative videos are muted, loop and play inline. JavaScript starts playback only when reduced motion is not requested; an accessible Play/Pause button remains available. Enabling reduced motion while playing pauses the video. Without JavaScript, native controls remain available. Modal triggers fall back to direct media links without JavaScript or native dialog support.

Closing a video modal pauses and resets playback. Playback failures are announced and native controls remain available.

### Page list

The element starts from the page it is placed on or from a page selected in the site tree, and lists that page's direct children or its siblings (pages with the same parent; for a top-level page the other top-level pages). The starting page itself is not a sibling unless "Include the starting page" is set. Lists use the current stage and only contain pages the visitor may view.

By default it lists the child pages of the current page shown in menus, in site tree order, as a list with summaries. The summary is the page's meta description or, if empty, the first 30 words of its content. The page the element is placed on is marked with `aria-current="page"` and the class `ee__page--current` wherever it appears. An empty list, or a selected page that no longer exists, renders only the optional title. The selected page is referenced only: it is not published with the element.

To split one list across several elements, give every part the same source, filters and sort order and set "Skip the first pages" to the number of pages the earlier parts show (e.g. part 1: maximum 3; part 2: skip 3). Skipping counts only pages the visitor may view. Random order cannot be split.

## Permissions and publication

Create/edit/delete/view checks delegate to Elemental and its page-aware access checks. The module adds no public media route and does not bypass protected-file access. Render elements through the normal Elemental area on published pages; draft preview remains available through Silverstripe's existing preview mechanism.

Media relations use `$owns` so recursive publication includes the files. Duplicating an element retains its library-file references; removing the element does not cascade-delete shared files.

## Developer documentation

Templates mirror the element namespace under:

```text
templates/Clesson/ElementalEssentials/Elements/
templates/Clesson/ElementalEssentials/Includes/
```

Override these templates in your theme to customise markup or image sizing. Normal images and posters use `ScaleMaxWidth(1600)`; the image modal uses the original asset. Keep `data-ee-*` attributes, dialog IDs, labels and controls when using the shipped JavaScript. The surrounding Elemental holder is unchanged. If you replace an element template completely, preserve or repeat the CSS and JavaScript `<% require %>` directives from the original template so that its assets still load.

CSS is scoped to `.ee` and uses:

```css
.ee {
  --ee-gap: 1.5rem;
  --ee-dialog-background: #fff;
  --ee-dialog-color: #111;
}
```

The rich-text field uses its own `TextMediaElement_Body_EditorConfig`, cloned from the CMS editor. Media/embed toolbar buttons are removed so media is selected in the block's dedicated fields.

### Page list themes and preview images

Each theme renders an include template with `$Items`; each item provides `$Page`, `$Summary`, `$Image` and `$IsCurrent`, and the element's `$ShowSummary` and `$ShowImage` are available through `$Up`:

```text
templates/Clesson/ElementalEssentials/Includes/PageList/List.ss
templates/Clesson/ElementalEssentials/Includes/PageList/Cards.ss
templates/Clesson/ElementalEssentials/Includes/PageList/Links.ss
```

Add project themes through config. The key becomes the CSS modifier `ee--page-list-<key>`; the template name is the key in UpperCamelCase. Translate the label with the key `Clesson\ElementalEssentials\Constants\ListTheme.<KEY>` (e.g. `LINK_GRID`):

```yaml
Clesson\ElementalEssentials\Elements\PageListElement:
  extra_themes:
    link-grid: 'Link grid' # renders Includes/PageList/LinkGrid.ss
```

Pages have no preview image by default. Name the `has_one` image relations of your page types, checked in order; the "Show preview image" option appears in the CMS only when relations are configured:

```yaml
Clesson\ElementalEssentials\Elements\PageListElement:
  image_relations:
    - ListImage
    - HeroImage
```

Cards scale with `--ee-card-min-width`, `--ee-card-border`, `--ee-card-radius` and `--ee-card-background`.

Subclass elements or use normal Silverstripe extensions to customise fields, permissions and templates. Do not bypass content validation when publishing. The shared lifecycle is a trait, not an additional selectable block.

### Structured data (JSON-LD)

If [clesson-de/silverstripe-json-ld](https://github.com/clesson-de/silverstripe-json-ld) is installed, the elements add schema.org nodes to the JSON-LD block of the page. Nothing else needs to be configured. Without that module the extensions are not registered.

| Element | Node |
|---|---|
| Image | `ImageObject` (title, alternative text, URL, size, format) |
| Video | `VideoObject` (title or file title, URL, poster as `thumbnailUrl`, `uploadDate`); decorative videos are skipped |
| Text/Media | `ImageObject`, `VideoObject` or `AudioObject` for the selected medium; text without medium adds nothing |
| Page list | `ItemList` with one `ListItem` (position, name, URL, preview image) per listed page |

Each node has the `@id` `<page URL>#element-<ID>`. To change or remove a node, add an extension with `updateJsonLd(array &$nodes, JsonLdContext $context)` to the element class; it runs after the module's own extension.

### Frontend build

Node.js 22 is specified in `.nvmrc`. From the module directory:

```bash
nvm use
npm ci
npm run build
```

Rollup produces `client/frontend/dist/bundle.js`; Sass produces `client/frontend/dist/bundle.css`. Filenames are stable and referenced with `<% require css(...) %>` and `<% require javascript(...) %>` directly in the Element templates. Run `composer vendor-expose` in the consuming application after rebuilding if exposed assets are not symlinked.

Use `npm run build:js` or `npm run build:css` separately. During development, run `npm run watch:js` and `npm run watch:css` in separate terminals.

### Tests

Standalone in the module directory (in-memory SQLite, JSON-LD module as dev dependency):

```bash
composer install
vendor/bin/phpunit
```

Or from the consuming Silverstripe application's root:

```bash
vendor/bin/phpunit --bootstrap vendor/silverstripe/framework/tests/bootstrap.php silverstripe-elemental-essentials/tests
```

Database tests use SapphireTest's isolated database and a named temporary asset store. The tiny blue image/video and silent audio fixtures were generated specifically for these tests.

Frontend tests run with `npm test` in the module directory.
Install the test browser first with `npx playwright install chromium`.

## License

BSD-3-Clause.
