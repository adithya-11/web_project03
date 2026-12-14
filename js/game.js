const el=id=>document.getElementById(id)
const grid=el('board')
const service=window.service,theme=window.theme,assist=window.assist
let state,busy=false,local=!service,startTime,swipe,preview=false,hint=0
const results=[]
function format(ms){
    const seconds=Math.floor(ms/1000)
    return Math.floor(seconds/60)+':'+String(seconds%60).padStart(2,'0')
}
function tick(){
    el('clock').textContent=format(state?.status==='active'&&state.moves?performance.now()-startTime:state?.ms||0)
}
setInterval(tick,200)
function render(){
    const {board,size:n,mode,moves,status}=state
    const focus=grid.contains(document.activeElement)?document.activeElement.dataset.tile:null
    el('title').textContent=mode
    const chapter={opener:'Story · Chapter 1',pass:'Story · Light the Pass',depot:'Story · Gift Depot'}[state.chapter]
    el('kind').textContent='WINTER WORKSHOP / '+(state.kind==='story'?chapter:state.kind==='collab'?'Shared board':state.kind==='challenge'?'Friend challenge':'Practice').toUpperCase()
    el('moves').textContent=moves+(moves===1?' move':' moves')
    const progress=board.filter((t,i)=>t===i+1).length/(board.length-1)
    el('progress').textContent=Math.round(progress*100)+'% placed'
    grid.style.setProperty('--n',n)
    grid.replaceChildren()
    const legal=neighbors(board,n)
    const complete=preview||status==='completed'
    ;(complete?goal(n):board).forEach((t,i)=>{
        const button=document.createElement('button')
        button.className='tile'
        button.dataset.tile=t
        if(t||complete){
            const number=document.createElement('span')
            number.textContent=t||''
            button.append(number)
            theme?.paint(button,t||n*n,n,mode)
        }
        if(legal.includes(i)&&!complete)button.classList.add('legal')
        if(t&&t===hint&&!complete)button.classList.add('hint')
        button.disabled=!t||complete
        button.setAttribute('aria-label',t?'Tile '+t+(legal.includes(i)?', movable':''):'Blank')
        button.onclick=()=>act('slide',t)
        grid.append(button)
    })
    if(focus)grid.querySelector('[data-tile="'+focus+'"]')?.focus({preventScroll:true})
    theme?.progress(progress)
    assist?.update(state,local)
    tick()
}
function practice(type,tile,config){
    if(type==='start'||type==='reset'){
        // Adaptive needs stored history, so the visit-only copy falls back to Normal and says so.
        const tier=config.tier==='Adaptive'?'Normal':config.tier
        const initial=type==='reset'?state.initial:generate(config.size,tier,crypto.getRandomValues(new Uint32Array(1))[0]%2147483646+1).board
        return {...config,tier,adaptive:config.tier==='Adaptive',reason:'Adaptive needs the workshop service; practice copy uses Normal.',initial,board:initial,moves:0,ms:0,hints:0,previews:0,spent:0,balance:0,status:'active'}
    }
    const next={...state}
    if(type==='slide'){
        next.board=applyMove(state.board,state.size,tile)
        next.moves++
        if(!distance(next.board,next.size))next.status='completed'
    }else assist.useLocal(next,type)
    next.ms=state.moves?Math.floor(performance.now()-startTime):0
    return next
}
function config(){
    return {size:+el('size').value,mode:el('mode').value,tier:el('tier').value}
}
// Results panel: everything shown here comes from server responses, and
// "Saved to rankings" appears only after POST /api/scores.php acknowledges the run.
async function finish(s){
    const panel=el('results')
    panel.replaceChildren()
    const add=(tag,text,cls)=>{
        const node=document.createElement(tag)
        node.textContent=text
        if(cls)node.className=cls
        panel.append(node)
        return node
    }
    add('h2','Scene restored')
    add('p',s.moves+' moves · '+format(s.ms)+' · '+(s.hints+s.previews+s.spent?'assisted':'clean run'))
    for(const reward of s.rewards||[])add('p',reward.label,'reward '+reward.type)
    if(s.next)add('p','Next '+s.size+'×'+s.size+' difficulty: '+s.next.tier+'. '+s.next.reason,'next')
    if(s.story){
        const line=add('p',s.story+' ','story')
        const link=document.createElement('a')
        link.href='story.php'
        link.textContent='Open the Story'
        line.append(link)
    }
    const save=add('p',s.kind==='collab'?'Collaborative runs are not ranked.':'Saving result…','save')
    if(s.kind==='collab')return
    const attempt=async()=>{
        save.textContent='Saving result…'
        try{
            const r=await service.saveScore(s.id)
            save.textContent='Saved to rankings · #'+r.rank+' in '+r.mode+' '+r.size+'×'+r.size+' '+r.tier+(r.assisted?' (assisted)':' (clean)')+' '
            const link=document.createElement('a')
            link.href='leaderboard.php?'+new URLSearchParams({mode:r.mode,size:r.size,tier:r.tier,assisted:r.assisted?1:0})
            link.textContent='View rankings'
            save.append(link)
        }catch(e){
            save.textContent='Not saved: '+e.message+' '
            const retry=document.createElement('button')
            retry.textContent='Retry save'
            retry.onclick=attempt
            save.append(retry)
        }
    }
    attempt()
}
let previewTimer,hintTimer
async function act(type,tile=0){
    const fresh=['start','reset','resume'].includes(type)
    if(busy||(!fresh&&(!state||state.status!=='active'||preview)))return
    if(type==='slide'&&!applyMove(state.board,state.size,tile)){
        el('message').textContent='Slide a tile next to the blank.'
        return
    }
    busy=true
    for(const id of ['mode','tier','size','shuffle','reset'])el(id).disabled=true
    const before=state
    try{
        if(!local){
            try{
                state=await service.send(type,state,tile,config())
            }catch(e){
                if(!e.offline)throw e
                local=true
                el('connection').textContent='Visit-only practice · No saves, rewards or later sync. Reload to reconnect.'
                if(state&&state.status==='active'&&!fresh){
                    state={...state,balance:0}
                    if(type==='extra'||type==='extend'){
                        render()
                        throw Error('Magic unavailable. Continue in practice mode.')
                    }
                }else if(type!=='reset')type='start'
            }
        }
        if(local)state=practice(type==='resume'?'start':type,tile,config())
        if(!state)throw Error('Run unavailable.')
        clearTimeout(hintTimer)
        hint=0
        if(fresh){
            el('results').replaceChildren()
            clearTimeout(previewTimer)
            preview=false
            theme?.begin(local?undefined:state.aurora)
        }
        startTime=performance.now()-state.ms
        el('message').textContent=local?'Practice only': 'Saved · Revision '+state.revision
        if(type==='preview'||type==='extend'){
            preview=true
            previewTimer=setTimeout(()=>{preview=false;render()},type==='extend'?6000:3000)
        }
        render()
        if(type==='hint'||type==='extra'){
            const searchStart=performance.now()
            const suggestion=await assist.search(state)
            if(!local)service.track({type:'hint',label:suggestion.label,ms:Math.round(performance.now()-searchStart),size:state.size})
            hint=suggestion.tile
            el('message').textContent=suggestion.label+' · Slide '+hint
            render()
            hintTimer=setTimeout(()=>{hint=0;render()},4500)
        }
        if(type==='slide'&&state.status==='completed'&&before.status==='active'){
            el('message').textContent='Scene restored! '+state.moves+' moves in '+format(state.ms)
            theme?.celebrate(!state.hints&&!state.previews&&!state.spent)
            if(local){
                results.push(state.mode+' · '+state.moves+' moves · '+format(state.ms))
                el('results').textContent='Visit-only results (not saved): '+results.join(' / ')
            }else finish(state)
        }
    }catch(e){
        el('message').textContent=e.message
        if(e.snapshot){
            state=e.snapshot
            startTime=performance.now()-state.ms
            render()
        }
    }finally{
        if(state){
            el('mode').value=state.mode
            el('size').value=state.size
            el('tier').value=state.adaptive?'Adaptive':state.tier
            el('reason').textContent=state.adaptive?state.reason+' Playing '+state.tier+'.':''
        }
        busy=false
        for(const id of ['mode','tier','size','shuffle','reset'])el(id).disabled=id==='reset'&&!state
    }
}
grid.onkeydown=e=>{
    if(!state)return
    const n=state.size,step={ArrowLeft:1,ArrowRight:-1,ArrowDown:-n,ArrowUp:n}[e.key]
    if(!step)return
    e.preventDefault()
    const i=state.board.indexOf(0)+step
    if(neighbors(state.board,n).includes(i))act('slide',state.board[i])
}
grid.onpointerdown=e=>{
    const tile=+e.target.closest('button')?.dataset.tile
    swipe=tile?[tile,e.clientX,e.clientY]:null
}
grid.onpointercancel=()=>swipe=null
grid.onpointerup=e=>{
    if(!swipe||!state)return
    const [t,x,y]=swipe,dx=e.clientX-x,dy=e.clientY-y
    swipe=null
    if(Math.max(Math.abs(dx),Math.abs(dy))<14)return
    grid.addEventListener('click',ev=>ev.stopPropagation(),{capture:true,once:true,signal:AbortSignal.timeout(350)})
    const step=Math.abs(dx)>Math.abs(dy)?Math.sign(dx):Math.sign(dy)*state.size
    if(state.board.indexOf(t)+step===state.board.indexOf(0))act('slide',t)
}
// Shared boards: each client polls the authoritative snapshot. Moves still go through
// POST /api/actions.php with an expected revision, so of two moves made from the same
// revision the server accepts one and returns a 409 snapshot to the other.
setInterval(async()=>{
    if(!state||state.kind!=='collab'||busy||local||document.hidden)return
    try{
        const latest=await service.send('sync',state,0,config())
        if(busy||!state||latest.id!==state.id)return
        const before=state
        el('connection').textContent='Shared with '+(latest.members||[]).slice(1).join(', ')+' · revision '+latest.revision+' · synced '+new Date().toLocaleTimeString()
        if(latest.revision===before.revision)return
        state=latest
        startTime=performance.now()-state.ms
        render()
        if(before.status==='active'&&state.status==='completed'){
            el('message').textContent='Scene restored together! '+state.moves+' moves in '+format(state.ms)
            theme?.celebrate(false)
            finish(state)
        }else el('message').textContent='Partner moved · revision '+state.revision
    }catch{
        el('connection').textContent='Shared board: sync paused, retrying…'
    }
},1500)
el('shuffle').onclick=()=>act('start')
el('reset').onclick=()=>act('reset')
for(const id of ['mode','tier','size'])el(id).onchange=()=>act('start')
act('resume')
