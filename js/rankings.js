const form=document.getElementById('filters'),status=document.getElementById('status'),body=document.querySelector('#ranks tbody')
const time=ms=>Math.floor(ms/60000)+':'+String(Math.floor(ms/1000)%60).padStart(2,'0')+'.'+String(Math.floor(ms%1000/100))
const params=new URLSearchParams(location.search)
for(const [k,v] of params)if(form.elements[k])form.elements[k].value=v
async function load(){
    const query=new URLSearchParams(new FormData(form))
    history.replaceState(null,'','?'+query)
    status.textContent='Loading rankings…'
    try{
        const response=await fetch('api/scores.php?'+query,{signal:AbortSignal.timeout(7000)})
        const result=await response.json()
        if(!response.ok)throw Error(result.error.message)
        const {entries,filters}=result.data
        body.replaceChildren(...entries.map(e=>{
            const tr=document.createElement('tr')
            if(e.mine)tr.className='mine'
            const variant=filters.mode+' · '+filters.size+'×'+filters.size+' · '+filters.tier+(filters.assisted==='1'?' · assisted':'')
            for(const value of [e.rank,e.player,variant,e.moves,time(e.ms),new Date(e.date.replace(' ','T')).toLocaleDateString()]){
                const td=document.createElement('td')
                td.textContent=value
                tr.append(td)
            }
            return tr
        }))
        status.textContent=entries.length?entries.length+' ranked run'+(entries.length===1?'':'s')+' (top 25 shown)':'No ranked runs yet for these filters. Finish one and save it from the Workshop.'
    }catch(e){
        body.replaceChildren()
        status.textContent=e.name==='TimeoutError'?'Rankings timed out. Try again.':e.message||'Rankings are unavailable right now.'
    }
}
form.onchange=load
load()
