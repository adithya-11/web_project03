window.service=(()=>{
    const csrf=document.querySelector('meta[name=csrf]').content
    async function request(route,body){
        let response
        try{
            response=await fetch('api/'+route+'.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body),signal:AbortSignal.timeout(7000)})
        }catch{
            throw Object.assign(Error('Connection interrupted.'),{offline:true})
        }
        const result=await response.json()
        if(!response.ok)throw Object.assign(Error(result.error.message),{snapshot:result.error.snapshot,offline:response.status===503})
        return result.data
    }
    async function send(type,state,tile,config){
        const actionId=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('')
        const body={actionId,type,tile,runId:state?.id,revision:state?.revision,...config}
        const route=['start','resume','reset','abandon','sync'].includes(type)?'runs':'actions'
        try{
            return await request(route,body)
        }catch(e){
            if(!e.offline)throw e
            if(route==='actions'){
                const latest=await request('runs',{...body,type:'check'})
                if(latest.accepted)return latest
                if(latest.revision!==body.revision)throw Object.assign(Error('Board changed.'),{snapshot:latest})
            }
            return request(route,body)
        }
    }
    // Ask the server to rank a completed run. Retrying with a new actionId is safe:
    // the server keys the result by run ID and returns the stored row.
    async function saveScore(runId){
        const body={actionId:id(),runId}
        try{
            return await request('scores',body)
        }catch(e){
            if(!e.offline)throw e
            return request('scores',{...body,actionId:id()})
        }
    }
    const id=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('')
    // Fire-and-forget client measurement (hint search outcome). Never blocks play.
    function track(event){
        request('analytics',{actionId:id(),...event}).catch(()=>{})
    }
    function preferences(settings){
        const actionId=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('')
        return request('preferences',{actionId,settings})
    }
    return {send,preferences,saveScore,track}
})()
