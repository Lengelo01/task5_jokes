# Zadatak 5 – JokeAPI, PHP i REST API

PHP aplikacija preuzima deset programerskih šala sa JokeAPI-ja i čuva ih u MySQL bazi. Početna stranica prikazuje do deset poslednjih zapisa. Novi zahtev šalje se kada u dnevniku nema zapisa ili je od poslednjeg pokušaja prošlo više od pet minuta.

## Pokretanje u XAMPP-u

1. Smesti projekat u `C:\xampp\htdocs\task5_jokes` i u XAMPP-u pokreni Apache i MySQL. Apache treba da ima uključen `mod_rewrite` i da dozvoli primenu pravila iz `.htaccess`.
2. U phpMyAdmin-u otvori karticu **Import** i uvezi `database.sql`. Skripta kreira bazu `task5_jokes` i tabele `jokes` i `logs`.
3. U PowerShell-u iz korena projekta kopiraj primer konfiguracije i instaliraj zavisnosti.

   ```powershell
   Copy-Item .env.example .env
   composer install
   ```

   Ako već imaš lokalni `.env`, zadrži ga i proveri vrednosti `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` i `DB_PASSWORD`. Potrebni su PHP 8.2 ili noviji sa ekstenzijom `pdo_mysql` i Composer.
4. Otvori [početnu stranicu](http://localhost/task5_jokes/). Za prvo preuzimanje šala potrebno je da PHP ima HTTPS pristup JokeAPI-ju.

## REST API

| Metoda i ruta | Rezultat |
| --- | --- |
| `GET /api/jokes` | Lista sortirana od najnovijeg zapisa ka najstarijem |
| `GET /api/jokes/{id}` | Šala sa lokalnim ID-em |
| `POST /api/jokes` | Dodavanje šale |
| `PUT /api/jokes/{id}` | Zamena sadržaja |
| `PATCH /api/jokes/{id}` | Izmena poslatih polja |
| `DELETE /api/jokes/{id}` | Brisanje šale |

Dodaj `?type=single` ili `?type=twopart` za filtriranje liste. Za POST, PUT i PATCH koristi zaglavlje `Content-Type: application/json`. Tip `single` zahteva `joke`, a tip `twopart` zahteva `setup` i `delivery`. Pri promeni tipa preko PATCH-a pošalji i sva obavezna polja novog tipa.

```json
{
    "type": "single",
    "joke": "Radi na mom računaru."
}
```

## Postman

1. U Postman-u izaberi **Import** i učitaj `Task5_Jokes_API.postman_collection.json`.
2. U promenljivama kolekcije podesi `baseUrl` na adresu aplikacije bez završne kose crte, na primer `http://localhost/task5_jokes`.
3. Pokreni celu kolekciju preko **Run collection**. POST automatski postavlja `jokeId`, a DELETE uklanja zapis koji je kolekcija napravila.

Dokumentacija za spoljašnji servis dostupna je na [JokeAPI](https://v2.jokeapi.dev/).
