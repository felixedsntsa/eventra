export function isFinePointer(): boolean {
    return typeof window !== 'undefined' && window.matchMedia('(pointer: fine)').matches
}
