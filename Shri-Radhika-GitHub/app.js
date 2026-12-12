const dlg=document.querySelector('dialog'),reply=dlg.querySelector('p')
dlg.onclick=e=>{
const v=e.target.dataset.topic
if(v)reply.textContent=v
}
const form=document.querySelector('#rfq'),q=new URLSearchParams(location.search)
if(form){
if(q.has('product'))form.f5.selectedIndex=Number(q.get('product'))+1
form.f2.value=q.get('market')||''
form.onsubmit=e=>{
e.preventDefault()
let text='Shri Radhika International | RFQ draft\n\n'
for(let label of form.querySelectorAll('label:not(.wide)')){
let field=label.querySelector('input,textarea,select')
text+=label.firstChild.textContent+' — '+field.value+'\n'
}
let a=document.createElement('a')
a.href=URL.createObjectURL(new Blob([text],{type:'text/plain;charset=utf-8'}))
a.download='RFQ-draft.txt'
a.click()
setTimeout(()=>URL.revokeObjectURL(a.href),5000)
form.querySelector('output').textContent='Draft prepared. No enquiry has been sent.'
}}
