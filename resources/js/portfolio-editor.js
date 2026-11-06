export function registerPortfolioEditor(Alpine) {
    Alpine.data('portfolioEditor', (initial) => ({
        gallery:initial.gallery || [], cover:initial.cover, social:initial.social, dragIndex:null, dirty:false,
        init() { this.guard=event=>{if(this.dirty){event.preventDefault();event.returnValue='';}};window.addEventListener('beforeunload',this.guard); },
        destroy() {window.removeEventListener('beforeunload',this.guard);},
        open(id) {document.getElementById(id).showModal();},
        receive(detail) {
            if(!['portfolio-cover','portfolio-social','portfolio-gallery'].includes(detail.picker)) return;
            if(detail.picker==='portfolio-cover') this.cover=detail.items[0] || null;
            else if(detail.picker==='portfolio-social') this.social=detail.items[0] || null;
            else for(const item of detail.items) if(!this.gallery.some(existing=>existing.media_id===item.id)) this.gallery.push({media_id:item.id,title:item.title,thumbnail:item.thumbnail,caption:'',emphasis:'standard'});
            this.dirty=true;
        },
        move(from,to) {if(from===null || to<0 || to>=this.gallery.length || from===to)return;this.gallery.splice(to,0,this.gallery.splice(from,1)[0]);this.dirty=true;},
    }));
}
