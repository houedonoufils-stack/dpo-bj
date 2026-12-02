/** Barre des 3 étapes de l'onboarding. */
export function Etapes({ actuelle }: { actuelle: 1 | 2 | 3 }) {
    const etapes = ['Votre organisation', 'Vos traitements', 'Vos formalités'];

    return (
        <ol className="flex flex-wrap gap-2">
            {etapes.map((titre, i) => {
                const numero = i + 1;
                const etat = numero < actuelle ? 'fait' : numero === actuelle ? 'actuelle' : 'a-venir';

                return (
                    <li
                        key={titre}
                        className={
                            'flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-semibold ' +
                            (etat === 'actuelle'
                                ? 'bg-[#0369A1] text-white'
                                : etat === 'fait'
                                  ? 'bg-[#DCFCE7] text-[#166534]'
                                  : 'bg-white text-[#64748B] ring-1 ring-[#BAE6FD]')
                        }
                    >
                        <span className="font-mono text-xs">{etat === 'fait' ? '✓' : numero}</span>
                        {titre}
                    </li>
                );
            })}
        </ol>
    );
}