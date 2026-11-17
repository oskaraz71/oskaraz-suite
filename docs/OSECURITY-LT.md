# oSecurity – Joomla svetainės saugumo audito komponentas

## Paskirtis

oSecurity yra „Oskaraz Suite“ šeimos Joomla administravimo komponentas, skirtas svetainės failų, nustatymų ir svarbiausių saugumo indikatorių auditui. Komponentas gali būti įdiegtas kartu su „Oskaraz Suite“ arba naudojamas kaip visiškai atskiras `com_osecurity` komponentas.

oSecurity nėra antivirusas ir automatiškai netrina aptiktų failų. Jo užduotis – surinkti faktus, parodyti riziką, išsaugoti skenavimo rezultatą ir pateikti prioritetizuotas rekomendacijas administratoriui. Toks veikimo modelis sumažina riziką pašalinti teisėtą Joomla arba plėtinio failą.

## Pagrindinės funkcijos

- pavojinguose arba įprastai rašomuose kataloguose esančių PHP ir panašių vykdomųjų failų paieška;
- žinomų incidento failų vardų ir įtartinų PHP konstrukcijų aptikimas;
- `images`, `media`, `tmp`, `cache`, `administrator/cache` ir `.well-known` katalogų tikrinimas;
- PHP vykdymą blokuojančių `.htaccess` užkardų kontrolė medijos kataloguose;
- katalogų ir `configuration.php` leidimų auditas;
- viešame kataloge paliktų konfigūracijos atsarginių failų aptikimas;
- aktyvių „Super User“ paskyrų inventorizacija;
- aktyvių Joomla suplanuotų užduočių inventorizacija;
- Joomla veiksmų žurnalo IP registravimo būsenos patikra;
- paskutinės patvirtintos atsarginės kopijos amžiaus kontrolė;
- saugumo balas, radinių suskirstymas pagal riziką ir konkrečios rekomendacijos;
- skenavimo sustabdymas, eigos rodymas ir išsaugotų rezultatų atnaujinimas;
- lietuviška ir angliška administravimo sąsaja bei radinių ataskaita.

## Kaip vyksta skenavimas

Paspaudus **Skenuoti**, komponentas pirmiausia atlieka greitas sistemos, leidimų, paskyrų, užduočių ir atsarginių kopijų patikras. Po to sudaroma tikrintinų failų eilė. Failai apdorojami nedideliais paketais, todėl naršyklė neužblokuojama, rodoma reali eiga ir tarp paketų galima saugiai paspausti **Stabdyti**.

Vieno skenavimo riba yra 25 000 tikrintinų failų. Pasiekus ribą ataskaita pažymima kaip dalinė. Rezultatai saugomi atskiroje `#__osecurity_scans` duomenų bazės lentelėje pagal skenavimą pradėjusį administratorių. Jie nepriklauso nuo Joomla talpyklos, todėl talpyklos išvalymas nekeičia ataskaitos, o naujas skenavimas parodo dabartinę failų sistemos būklę.

## Rizikos lygiai

- **Kritinis** – požymis gali tiesiogiai rodyti įsilaužimą, vykdomą kenkėjišką failą, viešą konfigūracijos kopiją arba visiems serverio naudotojams rašomą svarbų objektą.
- **Aukštas** – vykdomas failas yra kataloge, kuriame jo paprastai neturėtų būti, katalogo nepavyko patikrinti arba atsarginė kopija yra per sena.
- **Vidutinis** – trūksta apsaugos priemonės ar sistemos sustiprinimo veiksmo.
- **Žemas** – rekomenduojamas administracinis ar žurnalų nustatymo pagerinimas.
- **Informacija** – inventorizacinis įrašas, kurį verta peržiūrėti po incidento.

Saugumo balas skaičiuojamas nuo 100 taškų, mažinant jį pagal radinių kiekį ir sunkumą. Balas yra prioritetų indikatorius, o ne garantija, kad svetainėje nėra užkrato.

## PHP blokavimas medijos kataloguose

`images` ir `media` kataloguose rekomenduojama turėti `.htaccess`, kuris neleidžia per HTTP vykdyti arba atsisiųsti PHP ir kitų scenarijų failų. oSecurity patikrina, ar faile yra `FilesMatch` taisyklė su PHP tipo plėtiniais ir `Require all denied` draudimu.

Ši apsauga taikoma Apache ir suderinamiems LiteSpeed serveriams. Nginx serveris `.htaccess` failų neskaito, todėl analogiška taisyklė turi būti nustatyta virtualaus serverio konfigūracijoje. Vien failo buvimo nepakanka: po pakeitimo reikia pabandyti atidaryti specialiai sukurtą nekenksmingą `.php` failą tame kataloge ir įsitikinti, kad serveris grąžina HTTP 403, o ne vykdo kodą. Baigus testą failą būtina pašalinti.

Taisyklė, blokuojanti visus failus, kurių galutinis plėtinys yra `.php`, taip pat užblokuoja `paveikslas.jpg.php`. Papildoma dvigubų plėtinių taisyklė naudinga tik tada, kai jos šablonas tikrina pavojingą plėtinį failo pabaigoje. `php_flag engine off` veikia tik naudojant suderinamą `mod_php`; PHP-FPM ar CGI aplinkoje svarbiausia yra serverio prieigos ir handlerio taisyklė.

## Atsarginių kopijų kontrolė

Komponento nustatymuose administratorius nurodo paskutinės **patikrintos** atsarginės kopijos datą, leistiną jos amžių dienomis ir ar perspėjimas turi būti įjungtas. Patikrinta kopija reiškia, kad žinoma jos saugojimo vieta ir bent kartą patvirtinta, jog kopiją galima atkurti.

oSecurity pats atsarginių kopijų nekuria ir jų neatkuria. Jis primena, kada kopija paseno arba jos data apskritai nenustatyta.

## Daugiakalbystė

Komponentas turi `lt-LT` ir `en-GB` kalbos paketus. Sąsajos tekstai, skenavimo būsenos, rizikos žymos, radinių pavadinimai, rekomendacijos ir klaidų pranešimai rodomi pagal Joomla administravimo kalbą. Naujosiose ataskaitose saugomi kalbos raktai, todėl perjungus administravimo kalbą tas pats rezultatas gali būti parodytas kita kalba.

Senesnės, iki 0.2.2 versijos sukurtos ataskaitos gali turėti jau išsaugotą lietuvišką tekstą. Norint gauti visiškai anglišką ataskaitą, po atnaujinimo reikia atlikti naują skenavimą.

## Saugus darbo procesas po radinio

1. Neištrinti failo vien pagal vieną automatinį požymį.
2. Išsaugoti svetainės failų ir duomenų bazės kopiją už viešo katalogo ribų.
3. Palyginti pažymėtą failą su patikima Joomla ar plėtinio versija.
4. Įtartiną failą izoliuoti tik turint atkuriamą kopiją.
5. Patikrinti administratorių paskyras, MFA, suplanuotas užduotis, veiksmų žurnalą ir talpinimo valdymo skydelio cron užduotis.
6. Pakeisti Joomla, duomenų bazės, FTP, talpinimo ir susijusių administratorių slaptažodžius.
7. Atnaujinti Joomla branduolį ir visus plėtinius, pašalinti nebenaudojamus plėtinius.
8. Pakartoti OSecurity skenavimą ir įsitikinti, kad senas radinys neberodomas.

## Ribos

oSecurity negali patvirtinti, kad svetainė visiškai švari. Pirmoji versija tikslingai tikrina didžiausios rizikos vietas ir požymius, o ne kiekvieną Joomla failą. Ji neatlieka išorinės reputacijos analizės, neatpažįsta visų galimų užmaskavimo metodų, netikrina talpinimo paskyros už Joomla ribų ir automatiškai nevalo duomenų bazės.

Klaidingai teigiami radiniai galimi, nes teisėti plėtiniai kartais naudoja tas pačias PHP funkcijas kaip kenkėjiškas kodas. Galutinį sprendimą turi priimti administratorius arba saugumo specialistas, palyginęs failą su patikimu šaltiniu.

## Diegimas ir integracija

oSecurity diegiamas kaip standartinis Joomla `com_osecurity` ZIP paketas. Įdiegtas atskirai jis pasiekiamas Joomla administravimo komponentų meniu. Jei įdiegtas „Oskaraz Suite“, jo suvestinėje automatiškai rodoma veikianti oSecurity kortelė, atidaranti saugumo komponentą.

Atnaujinant komponentą naudojamas Joomla diegimo režimas `method="upgrade"`, todėl naują paketą galima įdiegti virš ankstesnės versijos. Prieš bet kokį produkcinės svetainės atnaujinimą vis tiek rekomenduojama turėti naują ir patikrintą failų bei duomenų bazės kopiją.
