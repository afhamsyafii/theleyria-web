export function editorialEditor(initial, options = {}) {
    return {
        blocks:[],media:initial.media||{},cover:initial.cover,social:initial.social,targetChoices:options.choices||{},dirty:false,newType:'text',dragIndex:null,imageDrag:null,target:null,counter:0,
        types:{text:'Editorial text',image:'Full-width photograph',pair:'Two-image composition',triple:'Three-image composition',image_text:'Image with text',video:'Cinematic film',quote:'Story highlight',gallery:'Image gallery',divider:'Section divider',...(options.types||{})},
        get supported(){return this.blocks.every(block=>block.schema_version===1 && Object.hasOwn(this.types,block.type));},
        init(){this.blocks=(Array.isArray(initial.blocks)?initial.blocks:[]).filter(block=>block && typeof block==='object').map(block=>({...block,_key:++this.counter,data:{...(block.data||{})}}));this.guard=e=>{if(this.dirty){e.preventDefault();e.returnValue='';}};window.addEventListener('beforeunload',this.guard);},
        destroy(){window.removeEventListener('beforeunload',this.guard);},
        defaults(type){
            const text={heading:'',subheading:'',text:'',quote:'',alignment:'left'};
            return JSON.parse(JSON.stringify({...{text,image:{images:[]},pair:{images:[],layout:'balanced'},triple:{images:[]},image_text:{...text,images:[],layout:'image_left',cta_label:'',cta_path:''},video:{video_url:'',caption:'',poster_id:null},quote:{quote:'',attribution:''},gallery:{images:[]},divider:{spacing:'normal'}},...(options.defaults||{})}[type]));
        },
        add(){this.blocks.push({type:this.newType,schema_version:1,data:this.defaults(this.newType),_key:++this.counter});this.dirty=true;},
        duplicate(index){const copy=JSON.parse(JSON.stringify(this.blocks[index]));copy._key=++this.counter;this.blocks.splice(index+1,0,copy);this.dirty=true;},
        startBlock(index,event){this.dragIndex=index;event.dataTransfer.effectAllowed='move';event.dataTransfer.setData('text/plain','story-block:'+index);},
        dropBlock(index,event){const value=event.dataTransfer.getData('text/plain');if(value.startsWith('story-block:'))this.move(Number(value.split(':')[1]),index);this.dragIndex=null;},
        startImage(block,index,event){this.imageDrag=index;event.dataTransfer.effectAllowed='move';event.dataTransfer.setData('text/plain','story-image:'+block+':'+index);},
        dropImage(block,index,event){const parts=event.dataTransfer.getData('text/plain').split(':');if(parts[0]==='story-image'&&Number(parts[1])===block)this.moveImage(block,Number(parts[2]),index);this.imageDrag=null;},
        move(from,to){if(!Number.isInteger(from)||from<0||from>=this.blocks.length||!Number.isInteger(to)||to<0||to>=this.blocks.length||from===to)return;this.blocks.splice(to,0,this.blocks.splice(from,1)[0]);this.dirty=true;},
        moveImage(block,from,to){const images=this.blocks[block].data.images;if(!Number.isInteger(from)||from<0||from>=images.length||!Number.isInteger(to)||to<0||to>=images.length||from===to)return;images.splice(to,0,images.splice(from,1)[0]);this.dirty=true;},
        pick(role,index=null){this.target={role,index};document.getElementById(options.pickerId||'story-media-picker').showModal();},
        receive(detail){if(detail.picker!==(options.pickerId||'story-media-picker')||!this.target)return;for(const item of detail.items)this.media[item.id]=item;
            const {role,index}=this.target;
            if(role==='cover')this.cover=detail.items[0]?.id||null;
            else if(role==='social')this.social=detail.items[0]?.id||null;
            else if(role==='poster')this.blocks[index].data.poster_id=detail.items[0]?.id||null;
            else {const block=this.blocks[index],limit={image:1,pair:2,triple:3,image_text:1,gallery:50}[block.type];for(const item of detail.items)if(block.data.images.length<limit&&!block.data.images.some(image=>image.media_id===item.id))block.data.images.push({media_id:item.id,caption:''});}
            this.dirty=true;this.target=null;
        },
        serialize(){return JSON.stringify(this.blocks.map(({type,schema_version,data})=>({type,schema_version,data})));},
    };
}
