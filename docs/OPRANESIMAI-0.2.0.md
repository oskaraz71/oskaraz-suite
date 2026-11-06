# oPranešimai 0.2.0

Šaltiniai jau atnaujinti C:/Projektai/oskaraz-suite. Perkėlimo scenarijaus vykdyti nereikia.
Diegimui naudoti visą paketą dist/standalone/pkg_opranesimai-0.2.0.zip.

## Po diegimo

1. Uždarykite visas oPranešimų programėlės ir naršyklės korteles, atverkite programėlę iš naujo. Apačioje turi būti 0.2.0. Tai leidžia aktyvuotis naujam service worker.
2. Telefone vieną kartą atsijunkite ir prisijunkite per naują oPranešimų prisijungimo langą, palikę „Prisiminti mane šiame įrenginyje“. Joomla įskiepiai System – Remember Me ir Authentication – Cookie turi būti įjungti. Standartinis Cookie įskiepio terminas 60 dienų, jį valdo administratorius. Slaptažodis programėlėje nesaugomas. Tai nėra amžina sesija: atsijungimas, slaptažodžio pakeitimas, išvalyti slapukai ar pasibaigęs rakto terminas gali pareikalauti prisijungti iš naujo. Nesaugoti bendrame telefone.
3. Super administratoriaus dėžutėje atverkite „Pristatymo patikra“. Turi būti įjungtas Task – oPranešimai įskiepis, aktyvi užduotis opranesimai.push, paleidžiama kas minutę, ir nesenas paskutinis paleidimas. Jei nėra VAPID rakto, pirmiausia pasirinkite „Parengti telefono pranešimus“.
4. Telefone pasirinkite „Įjungti pranešimus“ ir suteikite leidimą. Telefono nustatymuose įjunkite programėlės garsus bei ženkliukus. „Netrukdyti“, tylus režimas ir gamintojo baterijos ribojimai gali slopinti pranešimus. Programėlė nesiekia apeiti šių nustatymų.
5. Joomla → oPranešimai → Parinktys → Teisės: „Siųsti pranešimus“ leisti tik pasirinktoms administratorių / siuntėjų grupėms. Super administratoriai teisę turi savaime. Vien core.manage nuo šiol nesuteikia siuntimo teisės. Paprastas narys mato tik savo dėžutę ir Taip / Ne atsakymus.

## Foniniam pristatymui būtinas serverio cron

Vien lankytojų aktyvumu paremtas Joomla lazy scheduler negarantuoja pristatymo, kai svetainėje niekas nesilanko. Serverio valdymo skydelyje nustatykite kas minutę vykdomą cron:

```sh
* * * * * php /home/tavokosmet/domains/demokratai.online/public_html/cli/joomla.php scheduler:run --all
```

Naudokite hostingo pateiktą PHP CLI kelią ir svetainę palaikančią PHP versiją, jei paprastas `php` netinka. Komanda vykdo visas tuo metu priklausančias Joomla užduotis. Jos šiame darbe serveryje nepaleidau ir cron nenustačiau, nes neturiu hostingo prieigos. Po nustatymo „Pristatymo patikra“ turi rodyti atsinaujinantį paskutinio vykdymo laiką. `sent` reiškia priėmimą push tiekėjo pusėje, o ne patvirtintą telefono parodymą.

## Kaip veikia

- Prisijungimui naudojamas standartinis Joomla vartotojų valdiklis, CSRF ir Remember Me. PWA nelaiko slaptažodžio localStorage, IndexedDB ar savo duomenų bazėje.
- Telefone nėra foninio periodinio tikrinimo. Push pažadina service worker; šis vieną kartą paprašo tik prisijungusio vartotojo neperskaitytų kiekio ir parodo sistemos pranešimą. Jei sesijos atkurti nepavyksta, vis tiek parodomas bendras pranešimas, kviečiantis prisijungti; žinučių turinys neatskleidžiamas.
- Įprastai atverta dėžutė tikrinama kas 60 sekundžių ir grįžus į programėlę. Paslėpta dėžutė neapklausiama. Perskaičius žinutes ar atsijungus atnaujinamas / išvalomas ženkliukas.
- Push tiekėjui perduotas signalas galioja iki 24 valandų, kad trumpai neprisijungęs telefonas galėtų jį gauti. Matomas bendras pranešimas su neperskaitytų skaičiumi, be laiško teksto. Garso melodiją valdo operacinė sistema.
- iPhone / iPad: iOS / iPadOS 16.4+, įdiegta į pradžios ekraną ir suteiktas pranešimų leidimas. Badging API gali rodyti skaičių.
- Android: Chrome nepalaiko skaitinio Badging API; sistemos pranešimas suteikia ikonėlės indikatorių. Tikslaus raudono skaičiaus, kaip savosiose Android programose, PWA garantuoti negali. Neperskaitytų skaičius pateikiamas pranešimo tekste ir dėžutėje.
- Perskaičius kitame įrenginyje, uždarytos programėlės ženkliukas atsinaujins gavus kitą push arba atvėrus programėlę. Nesiunčiami tylūs foniniai pranešimai vien skaičiui sinchronizuoti.

Platformų dokumentacija: [Chrome Badging](https://developer.chrome.com/docs/capabilities/web-apis/badging-api), [WebKit Home Screen Badging](https://webkit.org/blog/14112/badging-for-home-screen-web-apps/).

## Patikros

PHP sintaksė patikrinta tiesiogiai vietiniu PHP CLI (build PATH šio PHP neturi). Joomla 5.3.4 tikros bibliotekos: MVC suderinamumas, Input filtrai, SQLite paslaugų testai ir VAPID parašo patikra. API testai tikrina narių, core.manage ir atskiros siuntimo teisės skirtumus, CSRF, užblokuotas paskyras, patikros duomenis. Prisijungimo formos testai tikrina standartinį Joomla POST, tokeną, Remember Me ir saugų grįžimo kelią. Node testai tikrina foninį worker be atvertų langų, klaidų / neprisijungimo fallback, skaičių, išvalymą, Android fallback, paleidimą ir paslėptus nario mygtukus. ZIP ir visų trijų manifestų versijos bei SQL keliai patikrinti. Duomenų bazės schemos nekeistos.

Tikroje svetainėje neatliktas prisijungimo po sesijos galiojimo pabaigos ir pristatymo į užrakintą Android / iPhone bandymas. Automatiniai testai nepakeičia šios patikros. Testai nesiuntė pranešimų nariams.

## Pakartotinis build

```powershell
cd C:\Projektai\oskaraz-suite
powershell -NoProfile -ExecutionPolicy Bypass -File .\build\build-product.ps1 -ProjectRoot C:\Projektai\oskaraz-suite -ProductId notifications_full -Version 0.2.0 -NoOpen
```

## Pakeisti projekto failai

- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/opranesimai.xml`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/access.xml`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/site/src/Controller/ApiController.php`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/site/src/Controller/SessionController.php`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/media/app/app.js`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/media/app/index.html`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/media/app/sw.js`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/src/Controller/DisplayController.php`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/src/Service/WebPush.php`
- `C:/Projektai/oskaraz-suite/packages/plugins/task/opranesimai/opranesimai.xml`
- `C:/Projektai/oskaraz-suite/packages/package/pkg_opranesimai/pkg_opranesimai.xml`
- `C:/Projektai/oskaraz-suite/tests/notifications/api.php`
- `C:/Projektai/oskaraz-suite/tests/notifications/compatibility.php`
- `C:/Projektai/oskaraz-suite/tests/notifications/login.php`
- `C:/Projektai/oskaraz-suite/tests/notifications/startup.cjs`
- `C:/Projektai/oskaraz-suite/tests/notifications/urls.cjs`
- `C:/Projektai/oskaraz-suite/tests/notifications/worker.cjs`
