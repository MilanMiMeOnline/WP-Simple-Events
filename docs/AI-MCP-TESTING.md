# MiMe 2.0.1 testen met Codex

Gebruik een aparte testsite en fictieve gegevens. Je AI-aanbieder kan de
eventinformatie verwerken die je via je client opvraagt of invult.

## Welke versies werken samen?

| MiMe | WordPress | WordPress MCP Adapter |
| --- | --- | --- |
| 2.0.0 | 6.9 en 7.2 getest | 0.7.3 |
| 2.0.1 | 6.9 en 7.2 getest | 0.7.3 en 0.7.4 |

Werk bij een bestaande koppeling eerst MiMe bij en daarna de adapter.
De kalender blijft ook werken als de koppeling uit staat.

## Probeer de volledige route

Vraag eerst welke site verbonden is en of je mag bewerken en publiceren.
Controleer het adres voordat je de volgende opdrachten een voor een geeft.

1. **Maak een concept.** “Maak op de testsite een concept voor de Winterfuif op
   vrijdag 15 januari 2027 om 20 uur in Antwerpen. Het feest eindigt op zaterdag
   16 januari om 10 uur. Schrijf een korte uitnodiging en toon de bewerklink.”
2. **Pas het aan.** “Wijzig de zaal naar De Wintertuin. Geef me de datum, uren,
   zaal en tekst ter controle. Laat het nog een concept.”
3. **Publiceer.** “Ik keur dit concept goed. Publiceer de Winterfuif nu op de
   testsite en geef me de publieke link.” Open die in een privévenster.
4. **Bewerk de live versie.** “Wijzig de start naar 20.30 uur. Ik bevestig dat
   die wijziging meteen op de testsite mag verschijnen.” Controleer ook de
   eindtijd, beschrijving en kalender. Het event moet dezelfde ID houden.

Per actie leest de client de laatste versie en haalt hij een nieuwe
aanvraagsleutel op. Bij een conflict moet je eerst de gewijzigde gegevens
opnieuw bekijken. Bij een onderbreking controleer je in WordPress wat er is
opgeslagen. Alleen een herhaling met dezelfde sleutel en dezelfde invoer is
beschermd tegen dubbel uitvoeren.

## Wat mag een verbinding doen?

* Met **Enable AI draft assistance** kan de assistent publieke events en eigen
  concepten lezen en eenmalige concepten aanmaken.
* **Allow editing** laat de assistent eigen eenmalige concepten aanpassen.
  Laat bij een onbekend einduur het eindveld leeg.
* **Allow publishing** werkt alleen met de rol **MiMe AI event publisher**.
  Die kan eigen concepten publiceren en met beide opties ook gepubliceerde
  events bijwerken. Een bevestiging komt van de client. WordPress toont geen
  tweede goedkeuringsscherm. Voor verplichte handmatige controle gebruik je
  de rol **MiMe AI draft assistant** en laat je publiceren uit.

Verwijderen, herhalingen wijzigen, nieuwe afbeeldingen uploaden en pagina’s
ontwerpen vallen buiten deze versie. Een bestaande toegankelijke afbeelding
kan wel worden geselecteerd. Wijzig opgemaakte beschrijvingen in WordPress.
De gewone eventpagina blijft je bestaande template gebruiken.

## Eigen testsite aansluiten

1. Installeer eerst MiMe 2.0.1 en daarna de officiële **WordPress MCP Adapter 0.7.4**
   op een aparte single-site WordPress-installatie (6.9 of getest 7.2, PHP 8.2+).
   [Officiële adapterdownload](https://github.com/WordPress/mcp-adapter/releases/tag/v0.7.4).
   Ook 0.7.3 blijft werken. Bij een upgrade vanaf MiMe 2.0.0 test je eerst
   met 0.7.3 en dan met 0.7.4. Controleer in de instellingen de actieve
   versie. De URL en de rechten van de verbinding blijven gelijk.
2. Zet onder **Events > Settings > AI assistance via MCP** de verbinding aan
   en sla op. Kopieer het daar getoonde verbindingsadres.
3. Maak onder **Users** een aparte gebruiker met de rol **MiMe AI draft assistant**.
   Kies voor een publicatietest bewust de rol **MiMe AI event publisher**
   en zet de gewenste extra opties aan. Maak voor die gebruiker een Application
   Password. Gebruik geen beheeraccount.
4. Voeg in Codex een HTTP-MCP-server toe met dit adres en authenticatie van het
   beperkte account. Gebruik HTTPS, behalve voor een site op `localhost`.
   Zie het technische aansluitprofiel hieronder. Plaats wachtwoorden nooit in
   deze chat, een prompt, het project of een event.
5. Open een nieuwe Codex-chat waarin de zeven MiMe-tools beschikbaar zijn en
   voer de opdrachten hierboven uit. De instellingen en rol bepalen welke acties mogen.

Bij nieuwe installatie en bij een upgrade vanaf 1.1.x staat de verbinding uit.
Bij een update van 2.0.0 blijven de bestaande instellingen behouden. Zonder adapter blijven de
gewone pluginfuncties werken. Deze koppeling weigert andere adapterversies en
multisite; dat is een kwalificatiegrens, geen eis voor gewone kalenderfuncties.

## Wegwerp-testsite op deze computer

Vanuit de projectmap maakt `npm run test:mcp -- --keep` een afzonderlijke site op
`http://127.0.0.1:8892`. Gebruik `WPSE_MCP_PORT=8893` als de oude demo nog draait.
Neem het juiste poortnummer over in het aansluitprofiel. De kwalificatietests gebruiken uitsluitend testgegevens.
Na slagen blijven site en een testaccount met publicatierechten beschikbaar. De daglimiet wordt
voor de handmatige proef vrijgemaakt. De uitvoer vermeldt de tijdelijke map en
het stopcommando. Normaal `npm run test:mcp` ruimt alles op en test ook het
intrekken van credentials en uninstall; de keep-variant slaat die laatste
vernietigende stappen over.

`connection.json` en `codex-mcp.toml` in de tijdelijke map bevatten private authenticatie (alleen
leesbaar voor de eigenaar). Deel dat bestand niet. De tijdelijke site bevat ook
een testcontroller met een willekeurig geheim; gebruik deze fixture nooit op
productie. De beheerlogin staat alleen in het afgeschermde bestand `admin.json`. Gebruik die alleen
voor handmatige controle in de lokale browser, nooit voor de MCP-koppeling.
De normale projectdatabase wordt niet gewijzigd. Na stoppen kun je
de eigen tijdelijke map verwijderen.

Deze eenvoudige lokale demo gebruikt één WordPress Playground-worker.
De aparte technische controles gebruiken Docker met MariaDB om ook gelijktijdige
aanvragen te testen; de testmatrix omvat WordPress 6.9 en 7.2 met zowel adapter 0.7.3 als 0.7.4.

## Codex-aansluitprofiel

Codex ondersteunt HTTP-MCP-servers met headers uit omgevingsvariabelen. Bewaar
de Basic-header buiten de repository en geef die via `MIME_MCP_AUTHORIZATION`
aan het Codex-proces; de waarde is `Basic ` gevolgd door base64 van
`gebruikersnaam:application-password` (base64 is geen versleuteling).

```toml
[mcp_servers.mime_events_test]
url = "http://127.0.0.1:8892/wp-json/wpse-mcp/v1/events"
env_http_headers = { Authorization = "MIME_MCP_AUTHORIZATION" }
enabled_tools = ["wpse-events-get-context", "wpse-events-search-events", "wpse-events-get-event", "wpse-events-list-terms", "wpse-events-create-draft", "wpse-events-update-event", "wpse-events-publish-event"]
```

Een app die al draait erft een nieuw ingestelde shellvariabele niet automatisch.
De keep-run maakt daarom ook een privébestand `codex-mcp.toml` met een direct
bruikbare HTTP-header. Dit bestand **bevat een wachtwoord**: alleen leesbaar
voor de eigenaar, buiten het project, nooit delen of committen. Neem het
uitsluitend over in je persoonlijke Codex-MCP-instellingen/configuratie en
bewaar ook die configuratie privé. Herlaad daarna de MCP-configuratie of start
een nieuwe chat. De app/configuratie wordt niet automatisch gewijzigd door
het installeren van de plugin.

De lokale Codex CLI `0.167.0-alpha.4.1` accepteert `http_headers`. De nieuwere
`http_headers_helper` uit de actuele documentatie wordt door die geïnstalleerde
versie nog niet behouden; daarom gebruikt dit testprofiel die optie niet.
De eigenlijke taalproef in jouw desktopapp is nog een apart acceptatiepunt.
Bron: [officiële Codex-configuratie](https://developers.openai.com/codex/config-reference/)
(`http_headers`, `env_http_headers`, `enabled_tools`), aangevuld met lokale
configuratievalidatie. Dit profiel gebruikt WordPress Application Passwords,
geen OAuth-login of universeel remote-MCP-profiel.

## Uitschakelen en opruimen

Zet de MiMe-optie uit om alle MiMe-acties meteen te blokkeren. Trek daarnaast het
Application Password in bij de gebruiker en verwijder de Codex-verbinding.
De WordPress-credential is niet beperkt tot één endpoint; native WordPress-routes
blijven onder de accountrechten vallen. De beperkte rol kan eigen concepten via
WordPress bewerken. De publicatierol kan ook buiten MCP publiceren.
Trek die rol apart in als dat niet meer de bedoeling is.

De contextactie geeft voor een nieuwe opdracht een geldige `new_request_id`.
Gebruik bij herhalen dezelfde sleutel; vraag dan geen nieuwe contextsleutel aan.
Herhaalbescherming bewaart maximaal zeven dagen hashes, gebruiker-ID, event-ID
en status, zonder prompt of beschrijving. Er zijn maximaal 50 nieuwe aanvragen
per site per UTC-dag. Onzekere resultaten blijven gereserveerd. Uitschakelen wist
die bescherming niet. Uninstall verwijdert operationele AI-gegevens, de instellingen en
beide AI-rollen. events volgen de bestaande bewaarkeuze. De gebruiker en diens Application
Passwords blijven WordPress-beheer en worden niet automatisch verwijderd.
