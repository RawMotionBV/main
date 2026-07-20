# Galactic Commander (Expo Go)

Mobile-first sci-fi text strategy prototype for **Expo Go**.

## Expo Go — clickable link

1. Install dependencies:

```bash
npm install
```

2. Start public tunnel + Metro:

```bash
npm run start:go
```

3. Open the printed link on your phone (format):

`https://expo.dev/go?url=exp%3A%2F%2F...`

That link opens **Expo Go** and loads the game.

### Optional: ngrok (more stable than localtunnel)

```bash
NGROK_AUTHTOKEN=your_token npm run start:go
```

Get a free token at https://dashboard.ngrok.com/get-started/your-authtoken

## Notes

- Gameplay code: `App.js`
- Legacy web prototype files remain as reference (`index.html`, `style.css`, `app.js`)
