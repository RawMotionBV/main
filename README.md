# Galactic Commander (Expo Go)

Mobile-first sci-fi text strategy prototype for **Expo Go**.

## Expo Go met eigen ngrok (aanbevolen)

1. Maak een gratis ngrok-account en kopieer je **Authtoken**:  
   https://dashboard.ngrok.com/get-started/your-authtoken

2. Zet je token in `.env` (niet committen):

```bash
cp .env.example .env
# Bewerk .env en plak: NGROK_AUTHTOKEN=jouw_token_hier
```

3. Installeer en start:

```bash
npm install
npm run start:go
```

4. Open op je telefoon de link die in de terminal staat:

`https://expo.dev/go?url=...`

Die opent **Expo Go** met Galactic Commander.

Je kunt het token ook eenmalig via de shell zetten:

```bash
NGROK_AUTHTOKEN=jouw_token npm run start:go
```

Of expliciet ngrok forceren (vereist token in `.env` of env):

```bash
npm run start:go:ngrok
```

### Zonder ngrok (fallback)

Als `NGROK_AUTHTOKEN` niet gezet is, gebruikt `npm run start:go` **localtunnel** (`*.loca.lt`). Dat werkt, maar is minder stabiel dan eigen ngrok.

```bash
TUNNEL_PROVIDER=localtunnel npm run start:go
```

## Notes

- Gameplay code: `App.js`
- Legacy web prototype files remain as reference (`index.html`, `style.css`, `app.js`)
