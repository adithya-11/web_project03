const csrf=document.querySelector('meta[name=csrf]').content
const status=document.getElementById('status')
const id=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('')
async function social(body){
    const response=await fetch('api/social.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
        body:JSON.stringify({actionId:id(),...body}),signal:AbortSignal.timeout(7000)})
    const result=await response.json()
    if(!response.ok)throw Error(result.error.message)
    return result.data
}
// Each button names its action; its card supplies any selected values.
function payload(button){
    const d=button.dataset,scope=button.closest('li,article,.inline')||document
    const field=name=>scope.querySelector('[data-field="'+name+'"]')?.value
    switch(d.act){
        case 'request':return {type:'request',username:document.getElementById('friend-name').value.trim()}
        case 'respond':return {type:'respond',userId:+d.user,accept:d.accept==='1'}
        case 'visibility':return {type:'visibility',giftId:+d.gift,private:d.private==='1'}
        case 'share':return {type:'share',giftId:+d.gift,friendId:+field('to')}
        case 'challenge':return {type:'challenge',friendId:+d.friend,runId:+field('run')}
        case 'accept_challenge':return {type:'accept_challenge',challengeId:+d.challenge}
        case 'collab':{
            const card=button.closest('article')
            const pick=name=>card.querySelector('[data-field="'+name+'"]').value
            return {type:'collab',friendId:+d.friend,mode:pick('mode'),size:+pick('size'),tier:pick('tier')}
        }
        case 'join':return {type:'join',runId:+d.run}
    }
}
document.getElementById('social').addEventListener('click',async e=>{
    const button=e.target.closest('button[data-act]')
    if(!button)return
    const body=payload(button)
    button.disabled=true
    status.textContent='Working…'
    try{
        const data=await social(body)
        if(data.runId){location.href='workshop.php';return}
        sessionStorage.setItem('social-status',data.message||'Done: '+(data.status||body.type.replace('_',' ')))
        location.reload()
    }catch(err){
        status.textContent=err.name==='TimeoutError'?'The workshop did not answer. Nothing changed; try again.':err.message
        button.disabled=false
    }
})
document.getElementById('friend-name').addEventListener('keydown',e=>{
    if(e.key==='Enter')document.querySelector('[data-act=request]').click()
})
const note=sessionStorage.getItem('social-status')
if(note){status.textContent=note;sessionStorage.removeItem('social-status')}
