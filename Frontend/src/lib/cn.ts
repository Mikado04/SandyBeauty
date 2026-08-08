import { clsx, type ClassValue } from 'clsx'
import { twMerge } from 'tailwind-merge'

/**
 * Concatene des classes Tailwind en resolvant les conflits.
 *
 * `clsx` gere les conditions (`cond && 'classe'`), `twMerge` tranche quand deux
 * classes visent la meme propriete : `cn('p-4', 'p-8')` rend `p-8`. Sans lui,
 * les deux partent dans le DOM et c'est l'ordre de la feuille de style qui
 * decide, ce qui rend une prop `className` de surcharge inoperante au hasard.
 */
export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs))
}
