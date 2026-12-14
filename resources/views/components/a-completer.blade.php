@props(['valeur'])
{{-- Sur une seule ligne, sans condition Blade : Livewire entoure les conditions de commentaires, ce qui décalait le texte du pied de page. La valeur passe toujours par e() (échappée). --}}
{!! filled($valeur) ? e($valeur) : '<span class="a-completer">à compléter</span>' !!}