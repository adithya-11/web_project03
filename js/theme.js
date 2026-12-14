window.theme=(()=>{
    const get=id=>document.getElementById(id)
    const images={}
    function scene(mode){
        if(images[mode])return images[mode]
        const canvas=document.createElement('canvas')
        canvas.width=canvas.height=1000
        const c=canvas.getContext('2d')
        const glow=mode==='Gift Glow',aurora=mode==='Aurora'
        let seed=47
        const rand=()=> (seed=seed*48271%2147483647)/2147483647
        function rect(x,y,w,h,color){
            c.fillStyle=color
            c.fillRect(x,y,w,h)
        }
        function dot(x,y,r,color){
            c.fillStyle=color
            c.beginPath()
            c.arc(x,y,r,0,7)
            c.fill()
        }
        function tri(x,y,w,h,color){
            c.fillStyle=color
            c.beginPath()
            c.moveTo(x,y)
            c.lineTo(x-w,y+h)
            c.lineTo(x+w,y+h)
            c.fill()
        }
        const sky=c.createLinearGradient(0,0,0,1000)
        sky.addColorStop(0,glow?'#390e30':'#101b48')
        sky.addColorStop(.55,glow?'#aa393f':aurora?'#38e2cd':'#699dd2')
        sky.addColorStop(1,'#ecdaef')
        rect(0,0,1000,1000,sky)
        if(glow){
            for(let j=0;j<3;j++){
                for(let x=0;x<1000;x++){
                    const y=40+105*j+70*Math.sin(x/180+j)
                    rect(x,y,2,5,'#48262a')
                    if(x%55===0){
                        c.shadowBlur=32
                        c.shadowColor='#ffbc37'
                        dot(x,y+12,12,'#ffed99')
                        c.shadowBlur=0
                    }
                }
            }
            for(let j=0;j<3;j++)for(let i=0;i<5;i++){
                const x=i*230-90+j%2*95,y=330+j*220+rand()*90
                const color=['#be3548','#007774','#33467a','#8b315a'][(j+i)%4]
                rect(x,y,202,260,color)
                rect(x-7,y,216,48,'#ffffff33')
                rect(x+82,y,36,260,'#ffd879')
                rect(x,y+95,202,30,'#ffbc53')
                for(const d of [-1,1]){
                    dot(x+100+d*36,y-25,36,'#ffd879')
                    dot(x+100+d*36,y-25,20,color)
                }
            }
        }else{
            dot(770,185,86,'#fff6cd')
            if(aurora){
                for(let x=0;x<1000;x++){
                    const y=265+84*Math.sin(x/125)+48*Math.sin(x/69)
                    const ribbon=c.createLinearGradient(x,y-280,x,y)
                    ribbon.addColorStop(0,'#9154ff00')
                    ribbon.addColorStop(.83,'#51ffbba8')
                    ribbon.addColorStop(1,'#abffe200')
                    rect(x,y-280,1,280,ribbon)
                }
            }
            for(let i=0;i<6;i++){
                const x=i*225,y=280+rand()*225
                tri(x,y,390,470,'#385581')
                tri(x,y,97,117,'#d2f6ff')
            }
            dot(420,1940,1280,'#d8edff')
            function fir(x,y,s){
                rect(x-10,y-65,20,65,'#593441')
                for(let j=0;j<3;j++){
                    tri(x,y-(j+3)*s,s*(1.5-j*.22),s*2.5,'#0b4855')
                    tri(x,y-(j+3)*s,s*(.9-j*.132),s*1.5,'#aee2ea')
                }
            }
            for(let i=0;i<12;i++)fir(i*100,720+rand()*50,30+rand()*40)
            if(!aurora){
                rect(275,563,440,254,'#943f32')
                tri(495,375,285,231,'#512a3c')
                tri(495,360,285,206,'#f5fbff')
                rect(441,662,108,155,'#572f30')
                for(const x of [311,587])for(let i=0;i<4;i++)rect(x+i%2*46,649+Math.floor(i/2)*47,39,40,'#ffdf7a')
            }else{
                tri(500,720,330,280,'#86bbea')
                rect(487,510,26,210,'#192d4c')
                dot(500,510,48,'#ffd67a')
                dot(500,510,28,'white')
            }
            fir(89,936,122)
            fir(870,986,95)
            for(let i=0;i<530;i++)dot(rand()*1000,rand()*1000,rand()*4+1,'#ffffffaa')
        }
        return images[mode]=canvas.toDataURL()
    }
    const ids=['palette','accent','volume','contrast','motion','automatic']
    let unlocked=false,audio,loop,beat=0,progress=0,previous={},cascade=false
    // Board tilt: a few degrees toward the mouse with a moving glare. Mouse only, motion only.
    const board=get('board')
    board.addEventListener('pointermove',e=>{
        if(e.pointerType!=='mouse'||!motion())return
        const r=board.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height
        board.style.transform='perspective(1100px) rotateX('+((.5-y)*2.4).toFixed(2)+'deg) rotateY('+((x-.5)*3).toFixed(2)+'deg)'
        board.style.setProperty('--gx',x*100+'%')
        board.style.setProperty('--gy',y*100+'%')
        board.style.setProperty('--glare',1)
    })
    board.addEventListener('pointerleave',()=>{
        board.style.transform=''
        board.style.setProperty('--glare',0)
    })
    const reduced=matchMedia('(prefers-reduced-motion: reduce)')
    const motion=()=>get('motion').checked&&!reduced.matches
    function apply(){
        const p=get('palette').value
        const day=new Date().getHours()>=7&&new Date().getHours()<18
        const palette=p==='Auto'?(unlocked&&get('automatic').checked?'Aurora':day?'Day':'Night'):p
        document.body.dataset.palette=palette
        document.body.dataset.motion=motion()?'on':'off'
        document.body.classList.toggle('high',get('contrast').checked)
        const colors=palette==='Day'?['#805000','#006054','#98265a']:['#ffdc91','#84f7d4','#ffb2cd']
        document.body.style.setProperty('--accent',colors[get('accent').selectedIndex])
        document.querySelectorAll('.primary').forEach(b=>b.style.color=palette==='Day'&&!get('contrast').checked?'white':'#102737')
    }
    const key='winter-'+document.body.dataset.player
    let saved={}
    try{saved=JSON.parse(localStorage.getItem(key)||'{}')}catch{}
    let edited=false,saveTimer
    function settings(){
        return Object.fromEntries(ids.map(id=>[id,get(id).type==='checkbox'?get(id).checked:get(id).value]))
    }
    for(const id of ids){
        const input=get(id),prop=input.type==='checkbox'?'checked':'value'
        input[prop]=saved[id]??input[prop]
        input.oninput=()=>{
            edited=true
            saved[id]=input[prop]
            clearTimeout(saveTimer)
            saveTimer=setTimeout(()=>window.service?.preferences(settings()).catch(()=>{
                get('connection').textContent='Preferences saved on this device only.'
            }),350)
            apply()
            try{localStorage.setItem(key,JSON.stringify(saved))}catch{}
        }
    }
    apply()
    document.addEventListener('DOMContentLoaded',async()=>{
        if(!window.service)return
        try{
            const data=await window.service.preferences()
            if(edited||!data.palette)return
            saved=data
            for(const id of ids)get(id)[get(id).type==='checkbox'?'checked':'value']=saved[id]
            apply()
            localStorage.setItem(key,JSON.stringify(saved))
        }catch{}
    })
    setInterval(apply,60000)
    function note(frequency,delay=0){
        if(!audio)return
        const osc=audio.createOscillator(),gain=audio.createGain(),t=audio.currentTime+delay
        osc.frequency.value=frequency
        gain.gain.setValueAtTime(+get('volume').value*.001,t)
        gain.gain.linearRampToValueAtTime(0,t+.55)
        osc.connect(gain).connect(audio.destination)
        osc.start(t)
        osc.stop(t+.56)
    }
    get('music').onclick=()=>{
        if(audio){
            clearInterval(loop)
            audio.close()
            audio=null
            get('music').textContent='Play music'
        }else{
            audio=new AudioContext()
            get('music').textContent='Stop music'
            note(392)
            loop=setInterval(()=>{
                const f=[392,494,587,740,659,587,494,440][beat++%8]
                note(f)
                if(progress>.4)note(f/2)
                if(progress>.75)note(f*1.5,.2)
            },480)
        }
    }
    return {
        paint(button,t,n,mode){
            const grid=get('board')
            if(grid.dataset.scene!==mode){
                grid.dataset.scene=mode
                document.body.dataset.scene=mode
                grid.style.setProperty('--picture','url('+scene(mode)+')')
            }
            button.style.backgroundImage='var(--picture)'
            button.style.backgroundSize=n*100+'% '+n*100+'%'
            button.style.backgroundPosition=(t-1)%n*100/(n-1)+'% '+Math.floor((t-1)/n)*100/(n-1)+'%'
        },
        // aurora: server-derived flag (previous eligible completion was clean). The visit-only
        // practice copy has no server, so it falls back to this tab's session storage.
        begin(aurora){
            previous={}
            cascade=true
            const local=sessionStorage.getItem(key+'-aurora')
            sessionStorage.removeItem(key+'-aurora')
            unlocked=typeof aurora==='boolean'?aurora:!!local
            apply()
        },
        progress(value){
            progress=value
            const grid=get('board')
            grid.classList.toggle('finished',value===1)
            const current={}
            for(const b of grid.children){
                const t=b.dataset.tile
                current[t]=[b.offsetLeft,b.offsetTop]
            }
            if(cascade&&motion()){
                // New board: tiles settle in a diagonal wave (capped so 10×10 stays quick).
                const n=Math.sqrt(grid.children.length)
                ;[...grid.children].forEach((b,i)=>b.animate([{opacity:0,transform:'translateY(-14px) scale(.82)'},{opacity:1,transform:'none'}],
                    {duration:380,delay:Math.min(520,((i%n)+Math.floor(i/n))*(260/n)),easing:'cubic-bezier(.2,.8,.2,1)',fill:'backwards'}))
            }
            cascade=false
            const changed=Object.keys(current).filter(t=>previous[t]&&String(previous[t])!==String(current[t]))
            if(motion()&&changed.length===2&&changed.includes('0')){
                const t=changed.find(t=>t!=='0')
                const b=grid.querySelector('[data-tile="'+t+'"]')
                b.animate([{transform:'translate('+(previous[t][0]-b.offsetLeft)+'px,'+(previous[t][1]-b.offsetTop)+'px)'},{transform:'none'}],140)
            }
            previous=current
        },
        celebrate(clean){
            if(clean)sessionStorage.setItem(key+'-aurora','1')
            window.winterScene?.burst()
            if(motion())get('board').animate([{transform:'scale(1)'},{transform:'scale(1.035)'},{transform:'scale(1)'}],550)
            ;[523,659,784,1046].forEach((f,i)=>note(f,i*.13))
        }
    }
})()
