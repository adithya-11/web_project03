const csrf=document.querySelector('meta[name=csrf]').content
const status=document.getElementById('status')
const id=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('')
async function story(body){
    const response=await fetch('api/story.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
        body:JSON.stringify({actionId:id(),...body}),signal:AbortSignal.timeout(7000)})
    const result=await response.json()
    if(!response.ok)throw Object.assign(Error(result.error.message),{state:result.error.snapshot})
    return result.data
}
document.getElementById('actions').addEventListener('click',async e=>{
    const button=e.target.closest('button[data-act]')
    if(!button)return
    const act=button.dataset.act
    if(act==='restart'&&!confirm('Restart the story from Chapter 1? Gifts and Snowflakes are kept.'))return
    document.querySelectorAll('#actions button').forEach(b=>b.disabled=true)
    status.textContent='Working…'
    try{
        const data=await story({type:act,branch:button.dataset.branch,tier:document.getElementById('tier')?.value})
        if(act==='start')location.href='workshop.php'
        else location.reload()
    }catch(err){
        status.textContent=err.name==='TimeoutError'?'The workshop did not answer. Nothing changed; try again.':err.message
        document.querySelectorAll('#actions button').forEach(b=>b.disabled=false)
    }
})
