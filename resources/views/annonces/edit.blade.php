@extends('layouts.dashboard', ['activeSection' => 'annonces'])

@section('title', __('Modifier l\'annonce') . ' - TogoTroc Marketplace')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-white/10 p-5 sm:p-6">
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ __('Modifier l\'annonce') }}</h1>
        <p class="mt-1 text-[0.8125rem] text-slate-600 dark:text-slate-300">{{ __('Modifiez les informations et les photos de votre annonce.') }}</p>
    </div>

    <form action="{{ route('annonces.update', $annonce->id) }}" method="POST" enctype="multipart/form-data"
          class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-white/10 p-5 sm:p-6 space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <label class="space-y-1.5">
                <span class="text-[0.8125rem] font-bold">{{ __('Titre') }}</span>
                <input name="titre" value="{{ old('titre', $annonce->titre) }}" required maxlength="150" class="w-full rounded-xl border border-slate-200 px-3 py-3">
            </label>
            <label class="space-y-1.5">
                <span class="text-[0.8125rem] font-bold">{{ __('Catégorie') }}</span>
                <select name="categorie" required class="w-full rounded-xl border border-slate-200 px-3 py-3">
                    <x-categorie-options :selected="old('categorie', $annonce->categorie)" placeholder="Sélectionner une catégorie" />
                </select>
            </label>
            <label class="space-y-1.5">
                <span class="text-[0.8125rem] font-bold">{{ __('État') }}</span>
                <select name="etat" required class="w-full rounded-xl border border-slate-200 px-3 py-3">
                    <option value="Neuf" @selected(old('etat', $annonce->etat) === 'Neuf')>{{ __('Neuf') }}</option>
                    <option value="Usagé" @selected(old('etat', $annonce->etat) === 'Usagé')>{{ __('Usagé') }}</option>
                </select>
            </label>
            <label class="space-y-1.5">
                <span class="text-[0.8125rem] font-bold">{{ __('Lieu') }}</span>
                <input name="lieu" value="{{ old('lieu', $annonce->lieu) }}" required maxlength="100" class="w-full rounded-xl border border-slate-200 px-3 py-3">
            </label>
            <label class="space-y-1.5">
                <span class="text-[0.8125rem] font-bold">{{ __('Prix') }} (FCFA)</span>
                <input type="number" name="prix" value="{{ old('prix', (int) $annonce->prix) }}" required min="0" class="w-full rounded-xl border border-slate-200 px-3 py-3">
            </label>
            <label class="space-y-1.5">
                <span class="text-[0.8125rem] font-bold">{{ __('Stock') }}</span>
                <input type="number" name="stock" value="{{ old('stock', (int) $annonce->stock) }}" required min="1" class="w-full rounded-xl border border-slate-200 px-3 py-3">
            </label>
        </div>

        <label class="block space-y-1.5">
            <span class="text-[0.8125rem] font-bold">{{ __('Description') }}</span>
            <textarea name="description" required minlength="10" rows="5" class="w-full rounded-xl border border-slate-200 px-3 py-3">{{ old('description', $annonce->description) }}</textarea>
        </label>

        @php $photos = is_array($annonce->photos) ? $annonce->photos : []; @endphp
        <fieldset class="space-y-3">
            <legend class="text-[0.8125rem] font-bold">{{ __('Photos actuelles') }}</legend>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach($photos as $index => $photo)
                    @if($photo !== 'photo/default.png')
                        <div class="rounded-xl overflow-hidden border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-slate-800 p-2 space-y-2">
                            <img src="{{ $annonce->photoUrl($photo) }}" alt="{{ $annonce->titre }}" class="w-full h-28 object-cover rounded-lg">
                            <label class="flex items-center gap-1 text-[0.8125rem]">
                                <input type="radio" name="photo_principale" value="{{ $photo }}" @checked($index === 0)>
                                {{ __('Principale') }}
                            </label>
                            <label class="flex items-center gap-1 text-[0.8125rem] text-red-600">
                                <input type="checkbox" name="supprimer_photos[]" value="{{ $photo }}">
                                {{ __('Supprimer') }}
                            </label>
                        </div>
                    @endif
                @endforeach
            </div>
        </fieldset>

        <label class="block space-y-1.5">
            <span class="text-[0.8125rem] font-bold">{{ __('Ajouter des photos') }}</span>
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="block w-full">
        </label>

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-[0.8125rem] text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('dashboard', ['tab' => 'mes-annonces']) }}" class="min-h-11 px-4 py-2.5 rounded-xl border border-slate-200 font-bold text-[0.8125rem]">
                {{ __('Annuler') }}
            </a>
            <button type="submit" class="min-h-11 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-[0.8125rem]">
                {{ __('Enregistrer') }}
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/compresser-images.js') }}" defer></script>
@endpush
