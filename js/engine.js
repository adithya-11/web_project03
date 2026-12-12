function goal(n){
    return Array.from({length:n*n},(_,i)=>(i+1)%(n*n))
}
function distance(board,n){
    return board.reduce((sum,t,i)=>t?sum+Math.abs(i%n-(t-1)%n)+Math.abs(Math.floor(i/n)-Math.floor((t-1)/n)):sum,0)
}
function neighbors(board,n){
    const z=board.indexOf(0)
    return [z-n,z+n,z%n?z-1:-1,z%n<n-1?z+1:-1].filter(i=>i>=0&&i<board.length)
}
function applyMove(board,n,tile){
    const i=board.indexOf(tile),z=board.indexOf(0)
    if(!neighbors(board,n).includes(i))return null
    const next=board.slice()
    next[z]=tile
    next[i]=0
    return next
}
function generate(n,tier,seed){
    let board=goal(n),previous=-1
    const path=[]
    const random=()=>seed=seed*48271%2147483647
    let budget=n*({Easy:2,Normal:5,Hard:10}[tier])
    while(budget-->0||!distance(board,n)){
        const z=board.indexOf(0)
        const targets=board.map((_,i)=>i).filter(i=>
            (i%n===z%n||Math.floor(i/n)===Math.floor(z/n))&&i!==z&&
            (previous<0||Math.sign(i-z)!==Math.sign(previous-z)||(i%n===z%n)!==(previous%n===z%n)))
        const dest=targets[random()%targets.length]
        const step=Math.sign(dest-z)*(dest%n===z%n?n:1)
        for(let i=z;i!==dest;i+=step){
            previous=i
            path.push(board[i+step])
            board=applyMove(board,n,board[i+step])
        }
    }
    return {board,solution:path.reverse()}
}
