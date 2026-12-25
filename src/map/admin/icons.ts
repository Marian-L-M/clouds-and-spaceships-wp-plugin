import type { LibraryIcon } from '../types';
import { apiFetch } from './utils';

/** null until the library has been loaded. */
export let iconLibraryCache: LibraryIcon[] | null = null;

export async function loadIconLibraryIntoCache(): Promise< void > {
	iconLibraryCache = await apiFetch< LibraryIcon[] >( 'GET', '/icons' );
}
