import { editorialEditor } from './editorial-editor';
export function registerJournalEditor(Alpine) {
 Alpine.data('journalEditor', initial => ({
  ...editorialEditor(initial,{pickerId:'journal-media-picker',choices:initial.choices,types:{rich_text:'Rich text',list:'Editorial list',link:'Internal content link'},defaults:{rich_text:{heading:'',markdown:'',alignment:'left'},list:{heading:'',style:'bullet',items:['']},link:{label:'',target_type:'service',target_id:null}}}),
  relationValues:(initial.relations||[]).filter(r=>r&&typeof r.kind==='string'&&Number.isInteger(Number(r.target_id))).map(r=>r.kind+':'+r.target_id),
  serializeRelations(){return JSON.stringify(this.relationValues.map(value=>{const [kind,id]=value.split(':');return {kind,target_id:Number(id)};}));},
  linkValue(block){return block.data.target_type+':'+(block.data.target_id||'');},
  setLink(block,value){const [kind,id]=value.split(':');block.data.target_type=kind;block.data.target_id=Number(id);this.dirty=true;},
 }));
}
