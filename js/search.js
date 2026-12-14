importScripts('engine.js')
onmessage=({data:{board,n}})=>{
    const deadline=performance.now()+(n>4?70:220)
    const heap=[],seen=new Map()
    function push(node){
        let i=heap.length
        while(i){
            const parent=(i-1)>>1
            if(heap[parent].f<=node.f)break
            heap[i]=heap[parent]
            i=parent
        }
        heap[i]=node
    }
    function pop(){
        const root=heap[0],end=heap.pop()
        if(heap.length){
            let i=0
            while(2*i+1<heap.length){
                let child=2*i+1
                if(heap[child+1]?.f<heap[child].f)child++
                if(heap[child].f>=end.f)break
                heap[i]=heap[child]
                i=child
            }
            heap[i]=end
        }
        return root
    }
    let best=Infinity,greedy
    for(const index of neighbors(board,n)){
        const tile=board[index],score=distance(applyMove(board,n,tile),n)
        if(score<best){best=score;greedy=tile}
    }
    push({board,g:0,f:distance(board,n),first:0})
    seen.set(board.join(','),0)
    while(heap.length&&seen.size<18000&&performance.now()<deadline){
        const node=pop()
        if(node.f===node.g)return postMessage({tile:node.first,label:'A* hint'})
        for(const i of neighbors(node.board,n)){
            const tile=node.board[i],next=applyMove(node.board,n,tile)
            const key=next.join(','),g=node.g+1
            if(seen.has(key)&&seen.get(key)<=g)continue
            seen.set(key,g)
            push({board:next,g,f:g+distance(next,n),first:node.first||tile})
        }
    }
    postMessage({tile:greedy,label:'Greedy suggestion'})
}
