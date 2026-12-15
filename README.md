# Travely Widget WordPress Plugin

- [English](#english)
- [Eesti](#eesti)
- [Русский](#russian)

---

## Changelog

### 1.2.0

- Added Open Graph tags for shared tour card and best tour links: Facebook and messengers show the hotel photo, name and description instead of the site logo. On those pages, Open Graph tags from other plugins (Yoast SEO, Rank Math and others) are replaced. Enabled by default; can be turned off in **Settings -> Travely Widget**.

### 1.0.29

- Added an optional global primary color setting and secure appearance forwarding to every shortcode and Gutenberg block.

<a id="english"></a>
## English

### Installation

1. Download the `travely-widget-v*.zip` plugin archive from the [GitHub releases](https://github.com/Travely-ee/travely-widget-wordpress/releases).
2. Log in to the WordPress admin panel.
3. Go to **Plugins -> Add New -> Upload Plugin**.
4. Upload the archive and activate the plugin.

### Configuration

1. Go to **Settings -> Travely Widget** to configure the widget.
2. Enter your API key and the search results page path.
3. Create a new page with the `[travely-widget-results]` shortcode and the slug/path that you specified in the settings. This page will display the search results.

`Default language` is the fallback widget language used when the language cannot be detected automatically.

`Force default language` always uses the selected default language and ignores URL language, Polylang/WPML language and WordPress locale.

When `Force default language` is disabled, the plugin resolves the page language in this order:

1. URL `?language=`
2. URL `?lang=`
3. Polylang current language
4. WPML current language
5. WordPress locale
6. Default language

The language is selected at page level. Shortcodes on the same page use the same resolved language.

The `language` shortcode attribute overrides automatic language detection unless `Force default language` is enabled. Use `language="auto"` to keep the automatic detection order.

Shortcode examples:

```text
[travely-widget-search language="auto"]
[travely-widget-search language="rus"]
[travely-widget-search language="eng"]
[travely-widget-search language="est"]
[travely-widget-search language="lav"]

[travely-widget-search-country language="eng" columns="4"]
[travely-widget-country language="rus" columns="4"]
[travely-widget-best language="eng" columns="4"]
[travely-widget-results language="est"]
```

Do not mix different Travely Widget languages on the same page. The widget is loaded as a UMD bundle and exposes a global `window.TravelySearch` object, so only one language build can be safely used per page.

Search results path mode:

- `Single path for all languages` uses the common `Path to Search` setting for every resolved language.
- `Separate path for each language` uses `Estonian search path`, `English search path`, `Russian search path` and `Latvian search path`.

`Path mode` also controls which path fields are shown in the settings page. In `Single path for all languages`, only the common `Path to Search` field is shown. In `Separate path for each language`, only the `Language-specific paths` section is shown.

When a language-specific path is empty, the plugin falls back to the common `Path to Search`. If the common path is empty, it falls back to `/tour-search`.

The path is selected after the final language is resolved. For example, `[travely-widget-search language="rus"]` uses the Russian search path, `[travely-widget-search language="est"]` uses the Estonian search path, and `language="auto"` first resolves the page language and then chooses the matching path. When `Force default language` is enabled, the path is selected for the forced default language.

`Results background` sets the background colour of the embedded results iframe. Leave empty for transparent. Supported values: `transparent`, HEX (`#fff`, `#ffffff`), `rgb()`, `rgba()`, `hsl()`, `hsla()`.

Set `Primary color` in **Settings -> Travely Widget -> Primary color** using the native WordPress color picker. It is an optional global brand color for buttons, prices, active controls and other primary accents in every Travely Widget instance. Use a six-digit HEX value such as `#cc1c21`. Three-digit HEX values are accepted and expanded to six digits when saved. Leave the field empty to use the Travely Widget built-in orange palette (`#ff7a00`). This setting does not change warning or error colors.

The `travely_widget_primary_color` filter is an optional programmatic override and takes priority over the value selected in the admin settings. Its result is validated again: three-digit HEX values are expanded, six-digit values are lowercased, and other invalid values disable the override:

```php
add_filter( 'travely_widget_primary_color', function ( $primary_color ) {
    return '#cc1c21';
} );
```

The `background` shortcode attribute on `[travely-widget-results]` overrides the global setting for that individual shortcode:

```text
[travely-widget-results background="transparent"]
[travely-widget-results background="#ffffff"]
[travely-widget-results background="rgba(255,255,255,0.9)"]
```

`Country widget columns` sets the number of columns in the country widget grid. Supported values: `3` (default) and `4`.

The `columns` shortcode attribute on `[travely-widget-country]`, `[travely-widget-search-country]`, `[travely-widget-best]` and `[travely-widget-results]` overrides the global setting for that individual shortcode:

```text
[travely-widget-country columns="4"]
[travely-widget-search-country columns="3"]
[travely-widget-results columns="4"]
[travely-widget-best columns="4"]
```

`[travely-widget-results]` needs the setting as well: without search parameters the embedded booking application shows its home page with the same country widget.

Unsupported values fall back to `3`. The 4 column grid is used on screens wider than 1024px. Tablets and phones automatically fall back to the 3 column and single column layouts.

Supported widget languages:

- `est` - Estonian
- `eng` - English
- `rus` - Russian
- `lav` - Latvian

URL examples:

- `?language=est`
- `?language=eng`
- `?language=rus`
- `?language=lav`
- `?lang=et`
- `?lang=en`
- `?lang=ru`
- `?lang=lv`

For advanced multilingual path customization, use the `travely_widget_path_to_search` filter. The filter runs after the final path is selected:

```php
add_filter( 'travely_widget_path_to_search', function ( $path, $language ) {
    switch ( $language ) {
        case 'eng':
            return '/en/tour-search';
        case 'rus':
            return '/ru/tour-search';
        case 'lav':
            return '/lv/tour-search';
        case 'est':
        default:
            return '/tour-search';
    }
}, 10, 2 );
```

Primary-color appearance requires a remote Travely Widget build with `WidgetAppearance` support. Deploy both remote `widget` and `booking` targets before releasing/installing this WordPress plugin; configure the site color only after that rollout.

### Usage

Use the `[travely-widget-search]`, `[travely-widget-country]`, `[travely-widget-search-country]`, and `[travely-widget-best]` shortcodes in any post or page to display the Travely widgets.

`[travely-widget-best]` shows the agency's own Best Tours: the ones created in the Travely agency cabinet, section Best Tours. It uses the API key from the plugin settings; without a key the block shows nothing (the browser console shows `[TravelySearch] Best tours need the agency api key.`). If the key is wrong or the site domain is not allowed for it, the block shows nothing either and the console shows `[TravelySearch] Best tours request failed. Check the agency api key and that this site domain is allowed for it.`. Clicking a tour opens the results page (`Path to search`) on that tour. Attributes: `language` and `columns`, as in `[travely-widget-country]`. The block needs a remote Travely Widget build with Best Tours support: deploy the remote `widget` and `booking` targets before releasing or installing this plugin version.

### Open Graph

The plugin also reads v1 short hotel links (`?t=…`). Lists and invalid tokens keep the standard page preview.

When someone shares a tour link from the results page, Facebook and messengers read the page HTML. They do not run JavaScript and do not look inside the widget iframe, so on their own they show the site logo. The plugin adds Open Graph tags of the opened hotel to the `<head>` of the results page when `?path` opens a tour card (`?path=/tour-search/tours/…`) or a best tour (`?path=/tour-search/best/…`), whether the link was copied from the address bar or made with the **Share tour** button. For a best tour the plugin asks Travely which hotel the best tour is about now, with the API key from the settings; the answer is cached for an hour, because the agency can change the hotel of its best tour.

Tags:

- `og:title` — hotel name, stars, resort and country, for example `Sunrise Remal Beach 5* — Sharm-El-Sheikh, Egypt`;
- `og:description` — the first sentence of the hotel description, up to 160 characters;
- `og:image` — the main hotel photo (its wide version when there is one), with `og:image:width` and `og:image:height` when the size could be read;
- `og:url`, `og:type`, `og:site_name`.

Texts use the widget language of the page. Hotel data comes from the public Travely API and is cached for a month per hotel and language. When the tags cannot be built, the page is rendered as before (tags of other plugins stay) and the plugin tries again later:

- the Travely API did not answer (no connection or timeout): nothing new is looked up on the whole site for 10 minutes; links whose data is already cached keep their tags (the hotel of a best tour stays cached for an hour, hotel data for a month);
- the API answered with an error, the hotel or best tour is not published, or the API key is missing or not accepted for the site domain: on the next visit;
- the hotel has no name or no usable main photo: after 10 minutes;
- 30 hotels and best tours that were not cached yet were already looked up in the current minute (a best tour link with nothing cached needs two lookups: the best tour and its hotel): in the next minute.

If the photo server did not answer while the tags were built, they are built again after 10 minutes. There is no price or date: prices change daily, while Facebook caches the preview.

On these pages only, Open Graph tags printed in `wp_head` by other plugins (Yoast SEO, Rank Math and others) are replaced. Other pages are not changed. Tags hard-coded in a theme template outside `wp_head` are not replaced.

`Open Graph tags` in **Settings -> Travely Widget** turns this off. It is enabled by default.

Facebook caches previews. After updating the plugin, after the agency changed the hotel of a best tour that was already shared, or if a link was shared while the tags could not be built, open it in the [Sharing Debugger](https://developers.facebook.com/tools/debug/) and press **Scrape Again**.

Filters:

```php
// The results widget is rendered by a theme template instead of the page content.
add_filter( 'travely_widget_enable_open_graph', function ( $enabled, $post ) {
    return $enabled || is_page( 'tour-search' );
}, 10, 2 );

// Change the texts. $hotel has name, stars, region, country and excerpt;
// $best_id is the best tour id, or 0 for a tour card.
add_filter( 'travely_widget_open_graph_tags', function ( $tags, $hotel, $hotel_id, $language, $best_id ) {
    $tags['og:title'] = $hotel['name'] . ' ' . $hotel['stars'];

    return $tags;
}, 10, 5 );
```

With `travely_widget_enable_open_graph`, the plugin cannot see the widget's `language` attribute, so the language is detected as for `language="auto"`.

`travely_widget_api_origin` changes the Travely API address (default `https://travely.ee`). For testing only.

---

<a id="eesti"></a>
## Eesti

### Paigaldamine

1. Laadige alla plugina arhiiv `travely-widget-v*.zip` [GitHubi väljalasete lehelt](https://github.com/Travely-ee/travely-widget-wordpress/releases).
2. Logige sisse WordPressi halduspaneeli.
3. Avage **Pluginad -> Lisa uus -> Laadi plugin üles**.
4. Laadige arhiiv üles ja aktiveerige plugin.

### Seadistamine

1. Avage **Seaded -> Travely Widget**, et vidinat seadistada.
2. Sisestage oma API-võti ja otsingutulemuste lehe tee.
3. Looge uus leht shortcode'iga `[travely-widget-results]` ning kasutage sama slug'i/lehe teed, mille määrasite seadetes. Sellel lehel kuvatakse otsingutulemused.

`Default language` ehk vaikimisi keelt kasutatakse siis, kui keelt ei õnnestu automaatselt tuvastada.

`Force default language` ehk alati vaikimisi keele kasutamine tähendab, et plugin kasutab alati valitud vaikimisi keelt ning eirab URL-i keelt, Polylang/WPML-i keelt ja WordPressi lokaati.

Kui `Force default language` ei ole sisse lülitatud, määrab plugin lehe keele selles järjekorras:

1. URL `?language=`
2. URL `?lang=`
3. Polylangi praegune keel
4. WPML-i praegune keel
5. WordPressi lokaat
6. Default language

Keel valitakse lehe tasemel. Kõik sama lehe shortcode'id kasutavad sama tuvastatud keelt.

Shortcode'i atribuut `language` alistab automaatse keele tuvastamise, välja arvatud juhul, kui `Force default language` on lubatud. Kasutage `language="auto"`, et säilitada automaatne tuvastamise järjekord.

Shortcode'i näited:

```text
[travely-widget-search language="auto"]
[travely-widget-search language="rus"]
[travely-widget-search language="eng"]
[travely-widget-search language="est"]
[travely-widget-search language="lav"]

[travely-widget-search-country language="eng" columns="4"]
[travely-widget-country language="rus" columns="4"]
[travely-widget-best language="eng" columns="4"]
[travely-widget-results language="est"]
```

Ärge kasutage samal lehel Travely Widgeti erinevaid keeli. Vidin laaditakse UMD-bundle'ina ja loob globaalse objekti `window.TravelySearch`, seega saab ühel lehel turvaliselt kasutada ainult ühte keelebuild'i.

Otsingutulemuste tee režiim:

- `Single path for all languages` kasutab kõigi tuvastatud keelte jaoks ühist `Path to Search` seadistust.
- `Separate path for each language` kasutab välju `Estonian search path`, `English search path`, `Russian search path` ja `Latvian search path`.

`Path mode` määrab ka, millised tee väljad seadistuste lehel kuvatakse. Režiimis `Single path for all languages` kuvatakse ainult üldine `Path to Search` väli. Režiimis `Separate path for each language` kuvatakse ainult `Language-specific paths` sektsioon.

Kui keelepõhine tee on tühi, kasutab plugin ühist `Path to Search` väärtust. Kui ka ühine tee on tühi, kasutatakse `/tour-search`.

Tee valitakse pärast lõpliku keele tuvastamist. Näiteks `[travely-widget-search language="rus"]` kasutab vene otsinguteed, `[travely-widget-search language="est"]` kasutab eesti otsinguteed ja `language="auto"` tuvastab esmalt lehe keele ning valib seejärel sobiva tee. Kui `Force default language` on lubatud, valitakse tee sunnitud vaikimisi keele järgi.

`Results background` ehk tulemuste taustavärv määrab manustatud tulemuste iframe'i taustavärvi. Jätke tühjaks läbipaistvuse jaoks. Toetatud väärtused: `transparent`, HEX (`#fff`, `#ffffff`), `rgb()`, `rgba()`, `hsl()`, `hsla()`.

Määrake `Primary color` lehel **Seaded -> Travely Widget -> Primary color**, kasutades WordPressi sisseehitatud värvivalijat. See on valikuline üldine brändivärv nuppudele, hindadele, aktiivsetele juhtelementidele ja muudele põhivärvi aktsentidele kõigis Travely Widgeti eksemplarides. Kasutage kuuekohalist HEX-väärtust, näiteks `#cc1c21`. Kolmekohalised HEX-väärtused aktsepteeritakse ja laiendatakse salvestamisel kuuekohaliseks. Jätke väli tühjaks, et kasutada Travely Widgeti sisseehitatud oranži paletti (`#ff7a00`). Seadistus ei muuda hoiatus- ega veavärve.

Filter `travely_widget_primary_color` on valikuline programmiline alistus ja selle väärtus on halduspaneelis valitud seadistusest ülimuslik. Filtri tulemus valideeritakse uuesti: kolmekohalised HEX-värvid laiendatakse, kuuekohalised väärtused normaliseeritakse väiketähtedeks ja muud vigased väärtused keelavad kohandatud värvi:

```php
add_filter( 'travely_widget_primary_color', function ( $primary_color ) {
    return '#cc1c21';
} );
```

Atribuut `background` shortcode'is `[travely-widget-results]` alistab globaalse seadistuse selle konkreetse shortcode'i jaoks:

```text
[travely-widget-results background="transparent"]
[travely-widget-results background="#ffffff"]
[travely-widget-results background="rgba(255,255,255,0.9)"]
```

`Country widget columns` määrab riigividina ruudustiku veergude arvu. Toetatud väärtused: `3` (vaikimisi) ja `4`.

Shortcode'ide `[travely-widget-country]`, `[travely-widget-search-country]`, `[travely-widget-best]` ja `[travely-widget-results]` atribuut `columns` alistab globaalse seadistuse selle konkreetse shortcode'i jaoks:

```text
[travely-widget-country columns="4"]
[travely-widget-search-country columns="3"]
[travely-widget-results columns="4"]
[travely-widget-best columns="4"]
```

Ka `[travely-widget-results]` vajab seda seadistust: ilma otsinguparameetriteta kuvab manustatud broneerimisrakendus oma avalehte sama riigividinaga.

Toetamata väärtuste korral kasutatakse `3`. Neljaveeruline ruudustik kuvatakse ekraanidel, mis on laiemad kui 1024 px. Tahvelarvutites ja mobiilis kasutatakse automaatselt 3 veergu ja üheveerulist paigutust.

Toetatud vidina keeled:

- `est` - eesti
- `eng` - inglise
- `rus` - vene
- `lav` - läti

URL-i näited:

- `?language=est`
- `?language=eng`
- `?language=rus`
- `?language=lav`
- `?lang=et`
- `?lang=en`
- `?lang=ru`
- `?lang=lv`

Täpsemaks mitmekeelse tee kohandamiseks kasutage filtrit `travely_widget_path_to_search`. Filter käivitatakse pärast lõpliku tee valimist:

```php
add_filter( 'travely_widget_path_to_search', function ( $path, $language ) {
    switch ( $language ) {
        case 'eng':
            return '/en/tour-search';
        case 'rus':
            return '/ru/tour-search';
        case 'lav':
            return '/lv/tour-search';
        case 'est':
        default:
            return '/tour-search';
    }
}, 10, 2 );
```

Põhivärvi appearance nõuab `WidgetAppearance` toega Travely Widgeti kaugversiooni. Enne selle WordPressi plugina väljalaskmist või paigaldamist juurutage nii kaugsiht `widget` kui ka `booking`; seadistage saidi värv alles pärast seda.

### Kasutamine

Kasutage shortcode'e `[travely-widget-search]`, `[travely-widget-country]`, `[travely-widget-search-country]` ja `[travely-widget-best]` ükskõik millises postituses või lehel, et kuvada Travely vidinaid.

`[travely-widget-best]` kuvab agentuuri enda parimaid reise: need, mis on loodud Travely agentuuri kabinetis jaotises Best Tours. Kasutab plugina seadetes olevat API võtit; ilma võtmeta plokki ei kuvata (brauseri konsoolis on `[TravelySearch] Best tours need the agency api key.`). Kui võti on vale või saidi domeen pole selle võtme jaoks lubatud, plokki samuti ei kuvata ja konsoolis on `[TravelySearch] Best tours request failed. Check the agency api key and that this site domain is allowed for it.`. Reisil klõpsamine avab tulemuste lehe (`Path to search`) selle reisiga. Atribuudid: `language` ja `columns`, nagu `[travely-widget-country]` puhul. Plokk vajab Best Tours toega Travely Widgeti kaugversiooni: enne selle plugina versiooni väljalaskmist või paigaldamist juurutage kaugsihid `widget` ja `booking`.

### Open Graph

Plugin loeb ka v1 hotellide lühilinke (`?t=…`). Otsingutulemuste ja vigaste linkide puhul säilib lehe tavapärane eelvaade.

Kui keegi jagab tulemuste lehelt tuuri linki, loevad Facebook ja sõnumirakendused lehe HTML-i. Nad ei käivita JavaScripti ega vaata vidina iframe'i sisse, seega näitavad nad muidu saidi logo. Plugin lisab tulemuste lehe `<head>`-i avatud hotelli Open Graphi sildid, kui `?path` avab tuuri kaardi (`?path=/tour-search/tours/…`) või parima reisi (`?path=/tour-search/best/…`), olenemata sellest, kas link kopeeriti aadressiribalt või loodi nupuga **Jaga reisi**. Parima reisi puhul küsib plugin Travelylt seadetes oleva API võtmega, millise hotelli kohta parim reis praegu on; vastust hoitakse vahemälus tund aega, sest agentuur võib parima reisi hotelli muuta.

Sildid:

- `og:title` — hotelli nimi, tärnid, kuurort ja riik, näiteks `Sunrise Remal Beach 5* — Sharm-El-Sheikh, Egiptus`;
- `og:description` — hotelli kirjelduse esimene lause, kuni 160 märki;
- `og:image` — hotelli põhifoto (selle lai versioon, kui see on olemas), koos `og:image:width` ja `og:image:height` siltidega, kui suurus õnnestus lugeda;
- `og:url`, `og:type`, `og:site_name`.

Tekstid on lehe vidina keeles. Hotelli andmed tulevad Travely avalikust API-st ja neid hoitakse vahemälus kuu aega iga hotelli ja keele kohta. Kui silte ei saa koostada, kuvatakse leht nagu varem (teiste pluginate sildid jäävad alles) ja plugin proovib hiljem uuesti:

- Travely API ei vastanud (ühendus puudub või aegus): 10 minuti jooksul ei küsita kogu saidil midagi uut; lingid, mille andmed on juba vahemälus, saavad sildid edasi (parima reisi hotell püsib vahemälus tund aega, hotelli andmed kuu aega);
- API vastas veaga, hotell või parim reis pole avaldatud või API võti puudub või pole saidi domeeni jaoks lubatud: järgmisel külastusel;
- hotellil pole nime või sobivat põhifotot: 10 minuti pärast;
- jooksval minutil on juba küsitud 30 vahemälust puuduvat hotelli või parimat reisi (vahemälust puuduv parima reisi link vajab kahte päringut: parim reis ja selle hotell): järgmisel minutil.

Kui fotoserver siltide koostamise ajal ei vastanud, koostatakse need 10 minuti pärast uuesti. Hinda ja kuupäevi ei lisata: hinnad muutuvad iga päev, Facebook aga hoiab eelvaadet vahemälus.

Ainult nendel lehtedel asendatakse Open Graphi sildid, mida teised pluginad (Yoast SEO, Rank Math jt) `wp_head`-is väljastavad. Teisi lehti ei muudeta. Teema mallis väljaspool `wp_head`-i kirjutatud silte ei asendata.

Seade `Open Graph tags` jaotises **Seaded -> Travely Widget** lülitab selle välja. Vaikimisi on see sees.

Facebook hoiab eelvaateid vahemälus. Pärast plugina uuendamist, pärast seda, kui agentuur muutis juba jagatud parima reisi hotelli, või kui linki jagati ajal, mil silte ei saanud koostada, avage link [Sharing Debuggeris](https://developers.facebook.com/tools/debug/) ja vajutage **Scrape Again**.

Filtrid:

```php
// The results widget is rendered by a theme template instead of the page content.
add_filter( 'travely_widget_enable_open_graph', function ( $enabled, $post ) {
    return $enabled || is_page( 'tour-search' );
}, 10, 2 );

// Change the texts. $hotel has name, stars, region, country and excerpt;
// $best_id is the best tour id, or 0 for a tour card.
add_filter( 'travely_widget_open_graph_tags', function ( $tags, $hotel, $hotel_id, $language, $best_id ) {
    $tags['og:title'] = $hotel['name'] . ' ' . $hotel['stars'];

    return $tags;
}, 10, 5 );
```

Filtri `travely_widget_enable_open_graph` korral ei näe plugin vidina atribuuti `language`, seega määratakse keel nagu `language="auto"` puhul.

`travely_widget_api_origin` muudab Travely API aadressi (vaikimisi `https://travely.ee`). Ainult testimiseks.

---

<a id="russian"></a>
## Русский

### Установка

1. Скачайте архив `travely-widget-v*.zip` с плагином из [релизов GitHub](https://github.com/Travely-ee/travely-widget-wordpress/releases).
2. Войдите в админ-панель WordPress.
3. Перейдите в раздел **Плагины -> Добавить новый -> Загрузить плагин**.
4. Загрузите архив и активируйте плагин.

### Настройка

1. Перейдите в раздел **Настройки -> Travely Widget** для настройки виджета.
2. Введите API-ключ и путь к странице результатов поиска.
3. Создайте новую страницу с шорткодом `[travely-widget-results]` и slug/путём, который указан в настройках. На этой странице будут отображаться результаты поиска.

`Default language` или язык по умолчанию используется, если язык не удалось определить автоматически.

`Force default language` или принудительное использование языка по умолчанию означает, что плагин всегда использует выбранный язык и игнорирует язык из URL, Polylang/WPML и локаль WordPress.

Если `Force default language` выключен, плагин определяет язык страницы в таком порядке:

1. URL `?language=`
2. URL `?lang=`
3. Текущий язык Polylang
4. Текущий язык WPML
5. Локаль WordPress
6. Default language

Язык выбирается на уровне страницы. Все шорткоды на одной странице используют один и тот же определённый язык.

Атрибут шорткода `language` переопределяет автоматическое определение языка, если не включён режим `Force default language`. Используйте `language="auto"`, чтобы сохранить автоматический порядок определения.

Примеры шорткодов:

```text
[travely-widget-search language="auto"]
[travely-widget-search language="rus"]
[travely-widget-search language="eng"]
[travely-widget-search language="est"]
[travely-widget-search language="lav"]

[travely-widget-search-country language="eng" columns="4"]
[travely-widget-country language="rus" columns="4"]
[travely-widget-best language="eng" columns="4"]
[travely-widget-results language="est"]
```

Не смешивайте разные языки Travely Widget на одной странице. Виджет загружается как UMD-бандл и создаёт глобальный объект `window.TravelySearch`, поэтому на одной странице безопасно использовать только один языковой билд.

Режим пути к странице результатов поиска:

- `Single path for all languages` использует общий `Path to Search` для всех определённых языков.
- `Separate path for each language` использует отдельные поля `Estonian search path`, `English search path`, `Russian search path` и `Latvian search path`.

`Path mode` также определяет, какие поля пути отображаются на странице настроек. В режиме `Single path for all languages` показывается только общее поле `Path to Search`. В режиме `Separate path for each language` показывается только секция `Language-specific paths`.

Если языковой путь пустой, плагин использует общий `Path to Search`. Если общий путь тоже пустой, используется `/tour-search`.

Путь выбирается после итогового определения языка. Например, `[travely-widget-search language="rus"]` использует русский путь, `[travely-widget-search language="est"]` использует эстонский путь, а `language="auto"` сначала определяет язык страницы и затем выбирает соответствующий путь. Если включён `Force default language`, путь выбирается для принудительного языка по умолчанию.

`Results background` задаёт цвет фона встраиваемого iframe с результатами. Оставьте пустым для прозрачного фона. Поддерживаемые значения: `transparent`, HEX (`#fff`, `#ffffff`), `rgb()`, `rgba()`, `hsl()`, `hsla()`.

Задайте `Primary color` в разделе **Настройки -> Travely Widget -> Primary color** через встроенную палитру WordPress. Это необязательный общий фирменный цвет для кнопок, цен, активных элементов управления и других основных акцентов во всех экземплярах Travely Widget. Используйте шестизначное HEX-значение, например `#cc1c21`. Трёхзначные HEX-значения принимаются и при сохранении разворачиваются до шести знаков. Оставьте поле пустым, чтобы использовать встроенную оранжевую палитру Travely Widget (`#ff7a00`). Настройка не изменяет цвета предупреждений и ошибок.

Фильтр `travely_widget_primary_color` — необязательное программное переопределение, которое имеет приоритет над значением из админки. Результат фильтра повторно проверяется: трёхзначные HEX-цвета разворачиваются, шестизначные приводятся к нижнему регистру, а другие невалидные значения отключают переопределение:

```php
add_filter( 'travely_widget_primary_color', function ( $primary_color ) {
    return '#cc1c21';
} );
```

Атрибут `background` в шорткоде `[travely-widget-results]` переопределяет глобальную настройку для конкретного шорткода:

```text
[travely-widget-results background="transparent"]
[travely-widget-results background="#ffffff"]
[travely-widget-results background="rgba(255,255,255,0.9)"]
```

`Country widget columns` задаёт количество колонок в сетке виджета стран. Поддерживаемые значения: `3` (по умолчанию) и `4`.

Атрибут `columns` в шорткодах `[travely-widget-country]`, `[travely-widget-search-country]`, `[travely-widget-best]` и `[travely-widget-results]` переопределяет глобальную настройку для конкретного шорткода:

```text
[travely-widget-country columns="4"]
[travely-widget-search-country columns="3"]
[travely-widget-results columns="4"]
[travely-widget-best columns="4"]
```

Настройка нужна и шорткоду `[travely-widget-results]`: без параметров поиска встраиваемое приложение бронирования показывает свою главную страницу с тем же виджетом стран.

Неподдерживаемые значения заменяются на `3`. Сетка из 4 колонок применяется на экранах шире 1024px. На планшетах и телефонах автоматически используется вёрстка в 3 колонки и в одну колонку.

Поддерживаемые языки виджета:

- `est` - эстонский
- `eng` - английский
- `rus` - русский
- `lav` - латышский

Примеры URL:

- `?language=est`
- `?language=eng`
- `?language=rus`
- `?language=lav`
- `?lang=et`
- `?lang=en`
- `?lang=ru`
- `?lang=lv`

Для тонкой настройки многоязычных путей используйте фильтр `travely_widget_path_to_search`. Фильтр применяется после выбора итогового пути:

```php
add_filter( 'travely_widget_path_to_search', function ( $path, $language ) {
    switch ( $language ) {
        case 'eng':
            return '/en/tour-search';
        case 'rus':
            return '/ru/tour-search';
        case 'lav':
            return '/lv/tour-search';
        case 'est':
        default:
            return '/tour-search';
    }
}, 10, 2 );
```

Поддержка appearance основного цвета требует remote-сборку Travely Widget с поддержкой `WidgetAppearance`. Перед выпуском/установкой этого WordPress-плагина сначала разверните оба remote target — `widget` и `booking`; цвет сайта настраивайте после этого.

### Использование

Используйте шорткоды `[travely-widget-search]`, `[travely-widget-country]`, `[travely-widget-search-country]` и `[travely-widget-best]` в любой записи или странице, чтобы отобразить виджеты Travely.

`[travely-widget-best]` показывает лучшие туры самого агентства: те, что созданы в кабинете агентства Travely, раздел Best Tours. Использует API-ключ из настроек плагина; без ключа блок не показывается (в консоли браузера — `[TravelySearch] Best tours need the agency api key.`). Если ключ неверный или домен сайта для него не разрешён, блок тоже не показывается, а в консоли — `[TravelySearch] Best tours request failed. Check the agency api key and that this site domain is allowed for it.`. Клик по туру открывает страницу результатов (`Path to search`) сразу на этом туре. Атрибуты: `language` и `columns`, как у `[travely-widget-country]`. Блоку нужна remote-сборка Travely Widget с поддержкой Best Tours: перед выпуском/установкой этой версии плагина разверните remote target `widget` и `booking`.

### Open Graph

Для коротких ссылок на отели (`?t=…`) плагин также показывает превью отеля. Для поисковой выдачи и повреждённых ссылок остаётся обычное превью страницы.

Когда кто-то делится ссылкой на тур со страницы результатов, Facebook и мессенджеры читают HTML страницы. JavaScript они не выполняют и внутрь iframe виджета не заглядывают, поэтому сами по себе показывают логотип сайта. Плагин добавляет в `<head>` страницы результатов теги Open Graph открытого отеля, когда `?path` открывает карточку тура (`?path=/tour-search/tours/…`) или бест-тур (`?path=/tour-search/best/…`) — неважно, скопирована ссылка из адресной строки или сделана кнопкой **«Поделиться туром»**. Для бест-тура плагин спрашивает у Travely, про какой отель этот бест-тур сейчас, с API-ключом из настроек; ответ кэшируется на час, потому что агентство может поменять отель в бест-туре.

Теги:

- `og:title` — название отеля, звёзды, курорт и страна, например `Sunrise Remal Beach 5* — Шарм-Эль-Шейх, Египет`;
- `og:description` — первое предложение описания отеля, до 160 символов;
- `og:image` — главное фото отеля (его широкая версия, если она есть), плюс `og:image:width` и `og:image:height`, если размер удалось прочитать;
- `og:url`, `og:type`, `og:site_name`.

Тексты — на языке виджета этой страницы. Данные отеля берутся из публичного API Travely и кэшируются на месяц для каждого отеля и языка. Если теги собрать не удалось, страница выводится как раньше (теги других плагинов остаются), а плагин пробует снова позже:

- API Travely не ответил (нет соединения или таймаут): 10 минут на всём сайте ничего нового не запрашивается; ссылки, данные которых уже в кэше, теги сохраняют (отель бест-тура хранится в кэше час, данные отеля — месяц);
- API ответил ошибкой, отель или бест-тур не опубликован, API-ключа нет или домен сайта для него не разрешён: при следующем заходе;
- у отеля нет названия или пригодного главного фото: через 10 минут;
- за текущую минуту уже запрошено 30 отелей и бест-туров, которых не было в кэше (ссылке на бест-тур без кэша нужно два запроса: сам бест-тур и его отель): в следующую минуту.

Если при сборке тегов не ответил сервер фотографий, теги собираются заново через 10 минут. Цен и дат нет: цены меняются каждый день, а Facebook кэширует превью.

Только на этих страницах заменяются теги Open Graph, которые выводят в `wp_head` другие плагины (Yoast SEO, Rank Math и другие). Остальные страницы не меняются. Теги, прописанные в шаблоне темы мимо `wp_head`, не заменяются.

Настройка `Open Graph tags` в **Настройки -> Travely Widget** отключает это. По умолчанию включена.

Facebook кэширует превью. После обновления плагина, после того как агентство поменяло отель в бест-туре, которым уже поделились, или если ссылкой поделились, когда теги не удалось собрать, откройте её в [Sharing Debugger](https://developers.facebook.com/tools/debug/) и нажмите **Scrape Again**.

Фильтры:

```php
// The results widget is rendered by a theme template instead of the page content.
add_filter( 'travely_widget_enable_open_graph', function ( $enabled, $post ) {
    return $enabled || is_page( 'tour-search' );
}, 10, 2 );

// Change the texts. $hotel has name, stars, region, country and excerpt;
// $best_id is the best tour id, or 0 for a tour card.
add_filter( 'travely_widget_open_graph_tags', function ( $tags, $hotel, $hotel_id, $language, $best_id ) {
    $tags['og:title'] = $hotel['name'] . ' ' . $hotel['stars'];

    return $tags;
}, 10, 5 );
```

С фильтром `travely_widget_enable_open_graph` плагин не видит атрибут `language` виджета, поэтому язык определяется как при `language="auto"`.

`travely_widget_api_origin` меняет адрес API Travely (по умолчанию `https://travely.ee`). Только для тестов.
