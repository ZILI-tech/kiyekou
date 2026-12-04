/*
 * KIYèKOU : consultation hors connexion des dernières pages vues (lot 3).
 *
 * Pages publiques et tickets : le réseau d'abord. Sans réseau, ou si le réseau met plus de 3 secondes
 * à répondre, la dernière copie enregistrée est affichée, marquée comme copie. Les 40 dernières pages
 * vues sont gardées, sans les messages du moment (« Commande envoyée », erreurs de saisie).
 * Fichiers de l'application (/build) : la copie d'abord, leur nom change à chaque nouvelle version.
 * Photos : la copie d'abord, mise à jour en arrière-plan ; 80 photos au plus.
 * Les espaces marchand, direction, agent et livreur, le compte, le panier et les paiements ne sont
 * jamais enregistrés. La déconnexion efface les pages enregistrées.
 *
 * Ce fichier doit rester à la racine du site pour couvrir toutes les pages.
 */
const VERSION = 'v1';
const PAGES = `kiyekou-pages-${VERSION}`; // même nom dans resources/js/app.js
const FICHIERS = `kiyekou-fichiers-${VERSION}`;
const PHOTOS = `kiyekou-photos-${VERSION}`;
const SECOURS = `kiyekou-secours-${VERSION}`;
const PAGE_HORS_CONNEXION = '/hors-connexion';
const MAX_PAGES = 40;
const MAX_FICHIERS = 40;
const MAX_PHOTOS = 80;
const ATTENTE_RESEAU = 3000;

/* Seules ces pages, publiques, sont enregistrées. Tout le reste passe par le réseau sans copie. */
const PAGES_PUBLIQUES = [
    /^\/$/,
    /^\/recherche$/,
    /^\/categories(\/[^/]+)?$/,
    /^\/marchands\/[^/]+$/,
    /^\/c\/[^/]+$/,
    /^\/plan$/,
    /^\/assistant$/,
    /^\/suivi$/,
];
const FICHIERS_RACINE = ['/manifest.webmanifest', '/icone-192.png', '/icone-512.png', '/favicon.ico'];

self.addEventListener('install', (evenement) => {
    evenement.waitUntil(
        (async () => {
            // La page « hors connexion » est enregistrée sans session : aucune donnée personnelle dedans.
            const reponse = await fetch(PAGE_HORS_CONNEXION, { credentials: 'omit', cache: 'no-store' });
            if (!reponse.ok) throw new Error('Page hors connexion indisponible');
            const texte = await reponse.clone().text();
            await (await caches.open(SECOURS)).put(PAGE_HORS_CONNEXION, reponse);

            // Ses feuilles de style, scripts et polices, pour qu'elle s'affiche normalement.
            const fichiers = await caches.open(FICHIERS);
            const liens = new Set([...texte.matchAll(/(?:href|src)="([^"]*\/build\/[^"]+)"/g)].map((m) => new URL(m[1], self.location.origin).href));
            for (const lien of liens) {
                try {
                    await fichiers.add(lien);
                    if (lien.endsWith('.css')) {
                        const css = await (await fichiers.match(lien)).text();
                        // Polices des alphabets latins seulement (français et langues locales).
                        const polices = [...css.matchAll(/url\(["']?([^"')]+\.woff2)["']?\)/g)]
                            .map((m) => new URL(m[1], lien).href)
                            .filter((police) => /latin/.test(police));
                        await Promise.all(polices.map((police) => fichiers.add(police).catch(() => {})));
                    }
                } catch {
                    // Un fichier manquant n'empêche pas l'installation : il sera enregistré à la prochaine visite.
                }
            }
            await self.skipWaiting();
        })(),
    );
});

self.addEventListener('activate', (evenement) => {
    evenement.waitUntil(
        (async () => {
            const gardes = [PAGES, FICHIERS, PHOTOS, SECOURS];
            for (const nom of await caches.keys()) {
                if (nom.startsWith('kiyekou-') && !gardes.includes(nom)) await caches.delete(nom);
            }
            await self.clients.claim();
        })(),
    );
});

self.addEventListener('fetch', (evenement) => {
    const requete = evenement.request;
    const url = new URL(requete.url);
    if (url.origin !== self.location.origin) return;

    if (requete.method === 'POST' && url.pathname === '/deconnexion') {
        evenement.waitUntil(caches.delete(PAGES));
        return;
    }
    if (requete.method !== 'GET') return;

    if (requete.mode === 'navigate') {
        if (PAGES_PUBLIQUES.some((motif) => motif.test(url.pathname))) {
            evenement.respondWith(page(evenement, url));
        } else {
            evenement.respondWith(fetch(requete).catch(() => horsConnexion()));
        }
        return;
    }
    if (url.pathname.startsWith('/build/') || FICHIERS_RACINE.includes(url.pathname)) {
        evenement.respondWith(fichier(evenement));
        return;
    }
    if (url.pathname.startsWith('/storage/') && requete.destination === 'image') {
        evenement.respondWith(photo(evenement));
    }
});

/* Page publique : réseau d'abord, copie si le réseau manque ou traîne. */
async function page(evenement, url) {
    const cle = url.origin + url.pathname + url.search;
    const reseau = fetch(evenement.request);
    evenement.waitUntil(
        reseau
            .then((reponse) => {
                if (!enregistrable(reponse)) return;
                const copie = reponse.clone();
                return enregistrer(cle, copie);
            })
            .catch(() => {}),
    );

    const copie = await caches.match(cle, { cacheName: PAGES });
    if (!copie) {
        try {
            return await reseau;
        } catch {
            return horsConnexion();
        }
    }
    const reponse = await Promise.race([
        reseau.catch(() => null),
        new Promise((resoudre) => setTimeout(() => resoudre(null), ATTENTE_RESEAU)),
    ]);

    return reponse ?? marquerCopie(copie);
}

function enregistrable(reponse) {
    const type = reponse.headers.get('Content-Type') || '';
    const cache = reponse.headers.get('Cache-Control') || '';

    return reponse.status === 200 && reponse.type === 'basic' && !reponse.redirected && type.includes('text/html') && !cache.includes('no-store');
}

/* La copie garde son titre et sa date ; les messages du moment en sont retirés. */
async function enregistrer(cle, reponse) {
    const texte = (await reponse.text()).replace(/<!--flash-->[\s\S]*?<!--\/flash-->/g, '');
    const titre = (texte.match(/<title>([^<]*)<\/title>/) || [])[1] || '';
    const cache = await caches.open(PAGES);
    await cache.put(
        cle,
        new Response(texte, {
            headers: {
                'Content-Type': 'text/html; charset=utf-8',
                'X-Titre': encodeURIComponent(titre.trim()),
                'X-Enregistree-Le': new Date().toISOString(),
            },
        }),
    );
    await limiter(cache, MAX_PAGES);
}

/* La page affichée sait qu'elle est une copie : elle l'annonce en haut de l'écran. */
async function marquerCopie(copie) {
    const quand = copie.headers.get('X-Enregistree-Le') || '';
    const texte = (await copie.text()).replace('<html', `<html data-copie="${quand}"`);

    return new Response(texte, { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

async function horsConnexion() {
    const secours = await caches.match(PAGE_HORS_CONNEXION, { cacheName: SECOURS });

    return (
        secours ??
        new Response('<!DOCTYPE html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Hors connexion – KIYèKOU</title><body style="font-family:system-ui;padding:2rem"><h1>Pas de connexion internet</h1><p>Réessayez quand le réseau revient.</p></body></html>', {
            headers: { 'Content-Type': 'text/html; charset=utf-8' },
        })
    );
}

async function fichier(evenement) {
    const cache = await caches.open(FICHIERS);
    const copie = await cache.match(evenement.request);
    if (copie) return copie;
    const reponse = await fetch(evenement.request);
    if (reponse.ok && reponse.type === 'basic') {
        const aGarder = reponse.clone();
        evenement.waitUntil(cache.put(evenement.request, aGarder).then(() => limiter(cache, MAX_FICHIERS)));
    }

    return reponse;
}

async function photo(evenement) {
    const cache = await caches.open(PHOTOS);
    const copie = await cache.match(evenement.request);
    const reseau = fetch(evenement.request).then((reponse) => {
        if (reponse.ok && reponse.type === 'basic') {
            const aGarder = reponse.clone();
            evenement.waitUntil(cache.put(evenement.request, aGarder).then(() => limiter(cache, MAX_PHOTOS)));
        }

        return reponse;
    });
    if (copie) {
        evenement.waitUntil(reseau.catch(() => {}));

        return copie;
    }

    return reseau;
}

/* Les entrées les plus anciennes partent en premier. */
async function limiter(cache, max) {
    const cles = await cache.keys();
    for (const cle of cles.slice(0, Math.max(0, cles.length - max))) {
        await cache.delete(cle);
    }
}
