<!-- Flash messages serveur pour affichage en toast sur pages publiques -->
@if(session('success'))
    <div id="flash-success" data-message="{{ session('success') }}" class="hidden"></div>
@endif
@if(session('error') || (isset($errors) && $errors->any()))
    <div id="flash-error" data-message="{{ session('error') ?? $errors->first() }}" class="hidden"></div>
@endif

<!-- ================================================================= -->
<!-- MODALE DE SIGNALEMENT D'UNE ANNONCE                               -->
<!-- ================================================================= -->
<div id="signalement-modal" class="fixed inset-0 z-[120] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 hidden" style="display: none;" onclick="closeSignalementModal(event)">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-lg w-full max-h-[92vh] overflow-y-auto animate-[fadeIn_0.2s_ease-out]" onclick="event.stopPropagation()">
        <!-- En-tête -->
        <div class="p-5 sm:p-6 bg-gradient-to-r from-red-900 to-slate-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center text-red-200">
                    <span class="material-symbols-outlined text-[22px]">flag</span>
                </div>
                <div>
                    <h3 class="font-bold text-base sm:text-lg text-white">{{ __('Signaler cette annonce') }}</h3>
                    <p class="text-xs text-red-100/90">{{ __('Aidez-nous à maintenir TogoTroc Marketplace sûr') }}</p>
                </div>
            </div>


            <button type="button" onclick="closeSignalementModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer" title="{{ __('Fermer') }}">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <form id="signalement-modal-form" action="{{ route('signalements.store') }}" method="POST" enctype="multipart/form-data" class="p-5 sm:p-6 space-y-4">
            @csrf
            <input type="hidden" name="annonce_id" id="sig-modal-annonce-id" value="">

            <!-- Rappel de l'annonce concernée -->
            <div id="sig-modal-preview-box" class="flex items-center gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                <img id="sig-modal-annonce-photo" src="{{ asset('photo/default.png') }}" alt="{{ __('Annonce signalée') }}" class="w-14 h-14 rounded-xl object-cover border border-slate-200 flex-shrink-0">
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">{{ __('Annonce signalée') }}</span>
                    <p id="sig-modal-annonce-title" class="text-sm font-bold text-slate-900 truncate">{{ __('Article TogoTroc') }}</p>
                </div>
            </div>

            <!-- Choix du motif -->
            <div>
                <label for="sig-modal-motif" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    {{ __('Motif du signalement') }} <span class="text-red-500">*</span>
                </label>
                <select id="sig-modal-motif" name="motif" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-red-500/20 focus:border-red-600 cursor-pointer">
                    <option value="" disabled selected>{{ __('Sélectionner un motif...') }}</option>
                    @foreach(\App\Models\Signalement::MOTIFS as $motifOption)
                        <option value="{{ $motifOption }}">{{ __($motifOption) }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Description -->
            <div>
                <label for="sig-modal-description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    {{ __('Description détaillée') }} <span class="text-red-500">*</span>
                </label>
                <textarea id="sig-modal-description" name="description" rows="4" minlength="10" maxlength="2000" required
                          placeholder="{{ __('Expliquez clairement le problème constaté (au moins 10 caractères)...') }}"
                          class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-red-500/20 focus:border-red-600"></textarea>
            </div>

            <!-- Preuve image optionnelle -->
            <div>
                <label for="sig-modal-preuve" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    {{ __('Capture / Preuve (optionnelle)') }}
                </label>
                <input type="file" id="sig-modal-preuve" name="preuve" accept="image/jpeg,image/png,image/jpg,image/webp"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                <p class="text-[11px] text-slate-500 mt-1">{{ __('Formats acceptés : JPG, JPEG, PNG, WEBP (max 5 Mo).') }}</p>
            </div>

            <!-- Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center gap-3">
                <button type="button" onclick="closeSignalementModal()" class="w-1/2 py-2.5 px-4 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                    {{ __('Annuler') }}
                </button>
                <button type="submit" class="w-1/2 py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>{{ __('Envoyer') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/compresser-images.js') }}" defer></script>
@endpush
