@props(['sansResume' => false])
{{-- Les marques « flash » permettent au service worker de retirer ces messages des copies hors connexion. --}}
<!--flash-->
@if (session('succes'))
    <div role="status" class="mb-4 flex items-start gap-2 rounded-xl border border-feuille/30 bg-feuille-pale px-4 py-3 text-feuille">
        <x-icone nom="valider" class="mt-0.5" />
        <p class="font-medium">{{ session('succes') }}</p>
    </div>
@endif
@if (session('erreur'))
    <div role="alert" class="mb-4 flex items-start gap-2 rounded-xl border border-piment/30 bg-piment-pale px-4 py-3 text-piment">
        <x-icone nom="croix" class="mt-0.5" />
        <p class="font-medium">{{ session('erreur') }}</p>
    </div>
@endif
@if ($errors->any() && ! $sansResume)
    <div role="alert" class="mb-4 rounded-xl border border-piment/30 bg-piment-pale px-4 py-3 text-piment">
        <p class="font-semibold">
            {{ $errors->count() > 1 ? __('Quelques informations sont à corriger :') : __('Une information est à corriger :') }}
        </p>
        <ul class="mt-1 list-disc pl-5 text-[0.95rem]">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
<!--/flash-->
