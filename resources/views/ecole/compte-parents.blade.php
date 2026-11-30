@php
    $input = 'w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-escm-primary focus:ring-escm-primary';
@endphp

@extends('layouts.app')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <h3 class="text-sm font-semibold text-slate-900 mb-1">Compte parents</h3>
    <p class="text-sm text-slate-500 mb-4">Modifiez le nom, l’email ou le mot de passe d’un compte parent, ou supprimez le compte. Les étudiants liés restent inscrits.</p>
    <div class="divide-y divide-slate-100 border-t border-slate-100">
        @forelse($parents as $parent)
            @php
                $actif = (string) old('_parent') === (string) $parent->id;
                $enfants = $parent->enfants
                    ->map(fn ($enfant) => $enfant->nom_complet.($enfant->groupe ? ' ('.$enfant->groupe->nom.')' : ''))
                    ->implode(', ');
            @endphp
            <div class="py-4">
                <form method="POST" action="{{ route('ecole.compte-parents.update', $parent) }}" class="space-y-3"
                      x-data="{ motDePasse: @js($actif ? old('password', '') : ''), copie: false,
                          generer() {
                              const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
                              const bytes = new Uint8Array(12);
                              crypto.getRandomValues(bytes);
                              this.motDePasse = Array.from(bytes, (byte) => alphabet[byte % alphabet.length]).join('');
                              this.copie = false;
                          },
                          async copier() {
                              try {
                                  await navigator.clipboard.writeText(this.motDePasse);
                                  this.copie = true;
                                  setTimeout(() => { this.copie = false; }, 2000);
                              } catch (e) {
                                  this.copie = false;
                              }
                          }
                      }">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_parent" value="{{ $parent->id }}">
                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
                        <div>
                            <label for="parent-nom-{{ $parent->id }}" class="mb-1.5 block text-sm font-medium text-slate-700">Nom</label>
                            <input id="parent-nom-{{ $parent->id }}" type="text" name="name" value="{{ $actif ? old('name', $parent->name) : $parent->name }}" required maxlength="120" class="{{ $input }}">
                            @if($actif) @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                        <div>
                            <label for="parent-email-{{ $parent->id }}" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                            <input id="parent-email-{{ $parent->id }}" type="email" name="email" value="{{ $actif ? old('email', $parent->email) : $parent->email }}" required maxlength="255" autocomplete="off" class="{{ $input }}">
                            @if($actif) @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                        <div>
                            <label for="parent-password-{{ $parent->id }}" class="mb-1.5 block text-sm font-medium text-slate-700">Mot de passe</label>
                            <input id="parent-password-{{ $parent->id }}" type="text" name="password" x-model="motDePasse" minlength="8" maxlength="100" autocomplete="new-password" placeholder="Laisser vide pour le conserver" class="{{ $input }}">
                            @if($actif) @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">Étudiants liés : {{ $enfants !== '' ? $enfants : 'aucun' }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="motDePasse ? copier() : generer()" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50" x-text="motDePasse ? (copie ? 'Mot de passe copié' : 'Copier le mot de passe') : 'Générer un mot de passe'">Générer un mot de passe</button>
                        <button type="submit" class="rounded-lg bg-escm-primary px-3 py-2 text-xs font-medium text-white hover:bg-escm-primary-dark">Enregistrer</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('ecole.compte-parents.destroy', $parent) }}" class="mt-3" onsubmit='return confirm(@json('Supprimer le compte de '.$parent->name.' ? Les étudiants liés restent inscrits.'))'>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-red-600">Supprimer</button>
                </form>
            </div>
        @empty
            <p class="py-4 text-sm text-slate-500">Aucun compte parent pour le moment.</p>
        @endforelse
    </div>
</div>
@endsection
