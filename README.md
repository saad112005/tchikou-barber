# Tchikou Barber – تشيكو باربر

Site du barber shop **Tchikou Barber** (Oued Fès, Fès) : prix, réservation en ligne et carte fidélité (5 coupes = la 6e offerte).

- Site public : https://tchikou-barber.vercel.app
- Espace barbier : wp-admin du WordPress (menu « Tchikou Barber »)

## Organisation

```
frontend/   → page publique (FR + AR), servie par Vercel (HTML + CSS + JS, sans build)
frontend/api/book.js → fonction Vercel : envoie la réservation à WordPress et prévient le barbier (ntfy)
backend/    → plugin WordPress « tchikou-barber » (données, réservations, fidélité, admin du barbier)
docs/       → logo en grand format
```

### Comment ça marche

```
Client (téléphone)  →  Vercel (frontend)  →  /wp?rest_route=/tb/v1/...  →  WordPress (backend, AwardSpace)
```

`frontend/vercel.json` redirige `/wp` vers le WordPress : le navigateur ne parle qu'à Vercel (https, pas de CORS).

### API du plugin (`backend/tchikou-barber/includes/booking.php`)

| Méthode | Route | Rôle |
|---|---|---|
| GET | `tb/v1/public` | services, prix, horaires, liens, photos |
| GET | `tb/v1/slots?service=s1&date=AAAA-MM-JJ` | créneaux libres |
| POST | `tb/v1/book` | nouvelle réservation (limite 5/h par IP, 2 RDV à venir max par numéro, champ piège anti-robot) |
| POST | `tb/v1/loyalty` | nombre de coupes sur la carte fidélité |

Tout le reste (confirmer, « coupe faite », client au salon, prix, horaires) se fait dans wp-admin, avec le rôle **Barbier** qui n'a accès qu'au menu du salon.

## Installer

**Backend** : zipper le dossier `backend/tchikou-barber`, puis wp-admin → Extensions → Ajouter → Téléverser → Activer.
Réglages → Général → Fuseau horaire : **Casablanca**.

**Frontend** : importer le repo dans Vercel avec *Root Directory* = `frontend` (aucune commande de build).
Si l'adresse du WordPress change, modifier la ligne `destination` dans `frontend/vercel.json`.

### Notification au barbier

À chaque réservation, `frontend/api/book.js` envoie une notification gratuite via [ntfy](https://ntfy.sh).
Le barbier installe l'appli **ntfy** (Android / iPhone) et s'abonne au canal dont le nom est dans la variable Vercel `NTFY_TOPIC` (jamais dans le code).

Variables Vercel : `NTFY_TOPIC`, `WP_URL`.

## Sécurité

- Aucun mot de passe ni clé dans ce dépôt.
- Wordfence (pare-feu + 2FA) et UpdraftPlus (sauvegardes) installés sur le WordPress.
- En-têtes de sécurité dans `frontend/vercel.json`.
