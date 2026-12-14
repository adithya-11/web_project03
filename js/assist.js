window.assist=(()=>{
    const get=id=>document.getElementById(id)
    const actions=['hint','preview','extend','extra']
    for(const type of actions)get(type).onclick=()=>act(type)
    // Server snapshots carry the authoritative allowance (story chapters can limit it);
    // the visit-only practice copy computes the same tier rule locally.
    function free(s){
        if('freeHints' in s)return [s.freeHints,s.freePreviews]
        return [Math.max(0,(s.tier==='Easy'?2:1)-s.hints),Math.max(0,({Easy:2,Normal:1,Hard:0}[s.tier])-s.previews)]
    }
    function update(s,local){
        const [h,p]=free(s)
        get('allowance').textContent='Hints '+h+' · Previews '+p+' · '+(s.hints+s.previews?'Assisted':'Clean')
        const magic=!local&&s.magic!==false
        get('balance').textContent=local?'Magic unavailable in practice copy':'❄ '+s.balance+' Snowflakes'+(magic?'':' · magic is off for this board')
        const enabled=[h,p,magic&&s.balance>=1,magic&&!h&&s.balance>=2]
        actions.forEach((type,i)=>get(type).disabled=!enabled[i]||s.status!=='active'||preview)
    }
    function useLocal(s,type){
        const [h,p]=free(s)
        if(type==='hint'&&h)s.hints++
        else if(type==='preview'&&p)s.previews++
        else throw Error('Assistance unavailable.')
        if('freeHints' in s)type==='hint'?s.freeHints--:s.freePreviews--
    }
    function search(s){
        return new Promise(resolve=>{
            let worker,timer
            const fallback=()=>{
                worker?.terminate()
                clearTimeout(timer)
                const tile=neighbors(s.board,s.size).map(i=>s.board[i]).sort((a,b)=>
                    distance(applyMove(s.board,s.size,a),s.size)-distance(applyMove(s.board,s.size,b),s.size))[0]
                resolve({tile,label:'Greedy suggestion'})
            }
            try{
                worker=new Worker('js/search.js')
                timer=setTimeout(fallback,1200)
                worker.onerror=fallback
                worker.onmessage=e=>{
                    clearTimeout(timer)
                    worker.terminate()
                    resolve(e.data)
                }
                worker.postMessage({board:s.board,n:s.size})
            }catch{fallback()}
        })
    }
    return {update,useLocal,search}
})()
