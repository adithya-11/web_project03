// node tests/engine.test.mjs — runs the browser engine (js/engine.js) against the same fixtures as PHP.
import {readFileSync} from 'node:fs'
import vm from 'node:vm'
const ctx={}
vm.createContext(ctx)
vm.runInContext(readFileSync(new URL('../js/engine.js',import.meta.url),'utf8'),ctx)
const {cases}=JSON.parse(readFileSync(new URL('./fixtures/moves.json',import.meta.url),'utf8'))
let fail=0
const ok=(label,cond)=>{if(!cond)fail++;console.log((cond?'PASS ':'FAIL ')+label)}
for(const c of cases){
    const got=ctx.applyMove(c.board,c.size,c.tile)
    ok('move fixture: '+c.name,JSON.stringify(got)===JSON.stringify(c.expect))
}
for(const n of [3,4,6,8,10])for(const tier of ['Easy','Normal','Hard']){
    let good=true
    for(let seed=1;seed<=40;seed++){
        let {board,solution}=ctx.generate(n,tier,seed*104729)
        good&&=ctx.distance(board,n)>0
        for(const t of solution){board=ctx.applyMove(board,n,t);if(!board){good=false;break}}
        good&&=board&&ctx.distance(board,n)===0&&board[n*n-1]===0
    }
    ok(`generator ${n}×${n} ${tier}: solution replays to goal`,good)
}
console.log(fail?`\n${fail} failed`:'\nall passed')
process.exit(fail?1:0)
