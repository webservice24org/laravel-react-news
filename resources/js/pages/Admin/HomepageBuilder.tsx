import { DndContext, closestCenter, KeyboardSensor, PointerSensor, useSensor, useSensors, type DragEndEvent } from '@dnd-kit/core';
import { arrayMove, SortableContext, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { router } from '@inertiajs/react';
import { useRef, useState, type FormEvent } from 'react';
import toast from "react-hot-toast";
import ConfirmDialog from '@/pages/Admin/SocialCardTemplates/Components/Dialogs/ConfirmDialog';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription } from '@/components/ui/dialog';
import AppLayout from '@/layouts/app-layout';
declare function route(name: string, params?: any): string;

type SectionChoice = {key:string; label:string; preview:string; contentType:string};
export type SectionComponentKey = string;
export type SectionContentType = string;
type Section = { id: number; content_type: string | null; type: string; category_slug: string | null; video_category_id: number | null; advertisement_id: number | null; limit: number; order: number; status: boolean | number };
type Props = { sectionChoices: SectionChoice[]; sections: Section[]; categories: {id:number; name:string; slug:string}[]; videoCategories: {id:number; name:string}[]; advertisements?: {id:number; ad_name:string}[]; builderLayout: 'classic-news' | 'magazine-edition'; builderWritable: boolean };
const active = (s: Section) => s.status === true || s.status === 1;
const empty = {content_type:'news', type:'', category_slug:'', video_category_id:'', advertisement_id:'', limit:6};
const button = 'rounded border px-3 py-2 disabled:opacity-50';
function SectionRow({section, writable, busy, edit, remove, toggle}: {section:Section; writable:boolean; busy:boolean; edit:()=>void; remove:()=>void; toggle:()=>void}) {
    const sortable = useSortable({id:section.id, disabled: !writable || busy || !active(section)});
    return <div ref={sortable.setNodeRef} style={{transform:CSS.Transform.toString(sortable.transform),transition:sortable.transition}} className="flex flex-wrap items-center gap-3 rounded-lg border p-3">
        {writable && active(section) && <button type="button" aria-label={'Drag '+section.type} className="touch-none cursor-grab p-2" disabled={busy} {...sortable.attributes} {...sortable.listeners}>↕</button>}
        <div className="min-w-0 flex-1 break-words"><strong>{section.type}</strong><div className="text-sm">{section.category_slug || section.content_type || 'Legacy'} · Limit {section.limit} · Position {section.order}</div></div>
        <span>{active(section)?'Active':'Inactive'}</span>
        {writable && <div className="flex flex-wrap gap-2"><button className={button} disabled={busy} onClick={toggle}>{active(section)?'Disable':'Enable'}</button><button className={button} disabled={busy} onClick={edit}>Edit</button><button className={button} disabled={busy} onClick={remove}>Delete</button></div>}
    </div>;
}
export default function HomepageBuilder({sections,categories,videoCategories,advertisements=[],builderLayout,builderWritable,sectionChoices}:Props) {
    const [busy,setBusy]=useState(false);
    const lock=useRef(false);
    const [error,setError]=useState('');
    const [deleting,setDeleting]=useState<Section|null>(null);
    const [editing,setEditing]=useState<Section|null|undefined>(undefined);
    const [form,setForm]=useState(empty);
    const writable=builderWritable && builderLayout==='classic-news';
    const visible=sections.filter(active);
    const hidden=sections.filter(s=>!active(s));
    const sensors=useSensors(useSensor(PointerSensor,{activationConstraint:{distance:5}}),useSensor(KeyboardSensor,{coordinateGetter:sortableKeyboardCoordinates}));
    function begin(){if(lock.current)return false;lock.current=true;setBusy(true);setError('');return true;}
    function finish(){lock.current=false;setBusy(false);}
    function options(message?:string, success?:()=>void){return {preserveScroll:true,onFinish:finish,onError:(errors:Record<string,string>)=>{const text=Object.values(errors).join(' ') || 'Request rejected. Refresh and retry.';setError(text);toast.error(text);},onCancel:()=>{setError('Request cancelled. Refresh before retrying.');toast.error('Request cancelled.');},onSuccess:()=>{success?.();if(message)toast.success(message);}};}
    function closeEditor(){if(!lock.current){setEditing(undefined);setError('');}}
    function confirmDelete(){if(!writable||!deleting||!begin())return;router.delete(route('admin.homepage-builder.destroy',deleting.id),options('Section deleted successfully.',()=>setDeleting(null)));}
    function select(layout:string){if(!begin())return;setEditing(undefined);router.get(route('admin.homepage-builder'),{layout},{...options(),preserveState:false});}
    function drag(e:DragEndEvent){if(!writable||editing!==undefined||deleting!==null||!e.over||e.active.id===e.over.id)return;const from=visible.findIndex(s=>s.id===e.active.id),to=visible.findIndex(s=>s.id===e.over?.id);if(from<0||to<0||!begin())return;router.post(route('admin.homepage-builder.order'),{order:arrayMove(visible,from,to).map(s=>s.id)},options());}
    function edit(s:Section|null){if(!writable||lock.current)return;setError('');setEditing(s);setForm(s?{content_type:s.content_type||'news',type:s.type,category_slug:s.category_slug||'',video_category_id:String(s.video_category_id??''),advertisement_id:String(s.advertisement_id??''),limit:s.limit}:empty);}
    function submit(e:FormEvent){e.preventDefault();if(!writable||editing===undefined||!form.type||!begin())return;const data={...form,category_slug:form.content_type==='news'?form.category_slug||null:null,video_category_id:form.content_type==='video'&&form.video_category_id?Number(form.video_category_id):null,advertisement_id:form.advertisement_id?Number(form.advertisement_id):null};if(editing)router.put(route('admin.homepage-builder.update',editing.id),data,options('Section updated successfully.',()=>setEditing(undefined)));else router.post(route('admin.homepage-builder.store'),data,options('Section added successfully.',()=>setEditing(undefined)));}
    function row(s:Section){return <SectionRow key={s.id} section={s} writable={writable} busy={busy||editing!==undefined||deleting!==null} edit={()=>edit(s)} remove={()=>{if(writable&&!lock.current){setError('');setDeleting(s);}}} toggle={()=>{if(writable&&begin())router.put(route('admin.homepage-builder.status',s.id),{status:!active(s)},options());}}/>;}
    return <AppLayout><main className="mx-auto w-full max-w-5xl space-y-5 p-4 sm:p-6">
        <div className="flex flex-wrap items-center justify-between gap-3"><h1 className="text-2xl font-bold">Homepage Builder</h1><label>Layout <select className="rounded border p-2" value={builderLayout} disabled={busy||editing!==undefined||deleting!==null} onChange={e=>select(e.target.value)}><option value="classic-news">Classic News</option><option value="magazine-edition">Magazine Edition</option></select></label>{writable&&<button className={button} disabled={busy||editing!==undefined||deleting!==null} onClick={()=>edit(null)}>+ Add Section</button>}</div>
        {!writable&&<p className="rounded border p-3">Magazine Edition — Draft workspace. Editing is not available yet.</p>}
        {busy&&<p role="status">Saving or loading…</p>}{error&&<p role="alert" className="rounded border p-3 text-red-600">{error}</p>}
        <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={drag}><h2 className="font-semibold">Active sections ({visible.length})</h2><p className="text-sm">Only active sections can be reordered.</p><SortableContext items={visible.map(s=>s.id)} strategy={verticalListSortingStrategy}><div className="space-y-2">{visible.map(row)}{!visible.length&&<p>No active sections.</p>}</div></SortableContext></DndContext><h2 className="mt-5 font-semibold">Inactive sections ({hidden.length})</h2><div className="space-y-2">{hidden.map(row)}{!hidden.length&&<p>No inactive sections.</p>}</div>
        {writable&&<Dialog open={editing!==undefined} onOpenChange={open=>{if(!open)closeEditor();}}><DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-4xl" onPointerDownOutside={e=>e.preventDefault()} onInteractOutside={e=>e.preventDefault()} onEscapeKeyDown={e=>e.preventDefault()}><DialogHeader><DialogTitle>{editing?'Edit section':'Section Library'}</DialogTitle><DialogDescription>Choose a section type and configure its settings.</DialogDescription></DialogHeader>{error&&<p role="alert" className="text-red-600">{error}</p>}<form onSubmit={submit} className="min-w-0 space-y-4"><fieldset disabled={busy} className="space-y-4"><label className="block">Content type <select className="rounded border p-2" value={form.content_type} onChange={e=>setForm({...form,content_type:e.target.value,type:''})}><option value="news">News</option><option value="video">Video</option>{!['news','video'].includes(form.content_type)&&<option value={form.content_type}>{form.content_type} (legacy)</option>}</select></label><div className="grid grid-cols-2 gap-3 sm:grid-cols-3">{sectionChoices.filter(c=>c.contentType===form.content_type).map(c=><button type="button" key={c.key} aria-pressed={form.type===c.key} className={'rounded border p-2 '+(form.type===c.key?'ring-2 ring-blue-500':'')} onClick={()=>setForm({...form,type:c.key})}><img src={c.preview} alt="" className="h-24 w-full object-contain"/>{c.label}</button>)}</div>{form.type&&<p>Selected: {form.type}</p>}
        {form.content_type==='news'&&<label className="block">Category <select className="rounded border p-2" value={form.category_slug} onChange={e=>setForm({...form,category_slug:e.target.value})}><option value="">Select category</option>{form.category_slug&&!categories.some(c=>c.slug===form.category_slug)&&<option value={form.category_slug}>{form.category_slug} (existing)</option>}{categories.map(c=><option key={c.id} value={c.slug}>{c.name}</option>)}</select></label>}
        {form.content_type==='video'&&<label className="block">Video category <select className="rounded border p-2" value={form.video_category_id} onChange={e=>setForm({...form,video_category_id:e.target.value})}><option value="">All videos</option>{form.video_category_id&&!videoCategories.some(c=>String(c.id)===form.video_category_id)&&<option value={form.video_category_id}>Existing #{form.video_category_id}</option>}{videoCategories.map(c=><option key={c.id} value={c.id}>{c.name}</option>)}</select></label>}
        <label className="block">Limit <input className="rounded border p-2" type="number" min={1} max={50} required value={form.limit} onChange={e=>setForm({...form,limit:Number(e.target.value)})}/></label><label className="block">Advertisement <select className="rounded border p-2" value={form.advertisement_id} onChange={e=>setForm({...form,advertisement_id:e.target.value})}><option value="">None</option>{form.advertisement_id&&!advertisements.some(a=>String(a.id)===form.advertisement_id)&&<option value={form.advertisement_id}>Existing #{form.advertisement_id}</option>}{advertisements.map(a=><option key={a.id} value={a.id}>{a.ad_name}</option>)}</select></label><div className="flex gap-2"><button type="button" className={button} onClick={closeEditor}>Close</button><button className={button} disabled={!form.type}>Save section</button></div></fieldset></form></DialogContent></Dialog>}
        <ConfirmDialog open={deleting!==null} title="Delete section?" description="This section will be permanently deleted." confirmLabel="Delete" destructive loading={busy} onConfirm={confirmDelete} onCancel={()=>{if(!lock.current)setDeleting(null);}}/>
    </main></AppLayout>;
}
