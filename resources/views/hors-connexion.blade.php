{{--
    Page affichée sans réseau quand la page demandée n'a jamais été ouverte sur ce téléphone (lot 3).
    Elle est enregistrée par le service worker à l'installation, sans session, et liste en JavaScript
    les pages publiques et les tickets gardés dans le téléphone.
--}}
<x-layouts.public :titre="__('Hors connexion')" :recherche="false">
    <div x-data="pagesEnregistrees(@js(__('Enregistrée le :date')))" class="space-y-6">
        <div class="flex items-start gap-3">
            <span class="grid h-12 w-12 flex-none place-items-center rounded-full bg-mais-pale text-encre"><x-icone nom="hors-ligne" /></span>
            <div>
                <h1 class="font-titre text-2xl font-bold leading-tight text-encre">{{ __('Pas de connexion internet') }}</h1>
                <p class="mt-1 text-cendre">{{ __('Cette page n\'a pas encore été ouverte sur ce téléphone. Les pages et les tickets déjà vus restent consultables sans réseau.') }}</p>
            </div>
        </div>

        <section x-show="tickets.length" x-cloak aria-labelledby="titre-tickets">
            <h2 id="titre-tickets" class="font-titre text-lg font-bold text-encre">{{ __('Vos tickets') }}</h2>
            <p class="aide">{{ __('Montrez le QR code au marchand, même sans réseau.') }}</p>
            <ul class="mt-2 space-y-2">
                <template x-for="page in tickets" :key="page.url">
                    <li>
                        <a :href="page.url" class="surface flex items-center gap-3 px-4 py-3 hover:border-teinture">
                            <x-icone nom="commandes" class="text-teinture" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-encre" x-text="page.titre"></span>
                                <span class="block text-sm text-cendre" x-text="page.quand"></span>
                            </span>
                            <x-icone nom="fleche-droite" :taille="18" class="text-cendre" />
                        </a>
                    </li>
                </template>
            </ul>
        </section>

        <section x-show="pages.length" x-cloak aria-labelledby="titre-pages">
            <h2 id="titre-pages" class="font-titre text-lg font-bold text-encre">{{ __('Pages déjà vues') }}</h2>
            <ul class="mt-2 divide-y divide-trait rounded-xl border border-trait bg-white">
                <template x-for="page in pages" :key="page.url">
                    <li>
                        <a :href="page.url" class="flex items-center gap-3 px-4 py-3 hover:bg-voile">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium text-encre" x-text="page.titre"></span>
                                <span class="block text-sm text-cendre" x-text="page.quand"></span>
                            </span>
                            <x-icone nom="fleche-droite" :taille="18" class="text-cendre" />
                        </a>
                    </li>
                </template>
            </ul>
        </section>

        <p x-show="pret && !tickets.length && !pages.length" x-cloak class="rounded-xl bg-voile px-4 py-3 text-encre">
            {{ __('Aucune page enregistrée sur ce téléphone pour l\'instant. Quand le réseau revient, les pages que vous ouvrez sont gardées pour la prochaine coupure.') }}
        </p>
        <p x-show="!disponible" x-cloak class="rounded-xl bg-voile px-4 py-3 text-encre">
            {{ __('Ce navigateur ne garde pas de pages hors connexion. Utilisez Chrome ou Firefox à jour, sur un site en https.') }}
        </p>

        <div class="flex flex-wrap items-center gap-3 border-t border-trait pt-5">
            <button type="button" class="btn btn-primaire" @click="window.location.reload()">{{ __('Réessayer') }}</button>
            <button x-show="tickets.length || pages.length" x-cloak type="button" class="btn btn-contour btn-sm" @click="effacer()">{{ __('Effacer les pages enregistrées') }}</button>
        </div>
        <p class="aide">{{ __('Les espaces marchand, direction, agent et livreur, votre compte et le panier demandent une connexion : ils ne sont pas gardés dans le téléphone.') }}</p>
    </div>
</x-layouts.public>
