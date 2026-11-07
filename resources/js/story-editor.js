import { editorialEditor } from './editorial-editor';
export function registerStoryEditor(Alpine) { Alpine.data('storyEditor', initial => editorialEditor(initial)); }
