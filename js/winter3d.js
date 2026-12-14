// Winter Workshop · 3D backdrop (Three.js r187, vendored in assets/vendor, MIT licence).
// One module drives two looks: the landing hero (data-variant="hero") and the calmer
// in-game backdrop (data-variant="ambient"). Everything here is decoration: game state
// never depends on it, and it stops completely when motion is off or WebGL is missing.
import {
    WebGLRenderer, Scene, PerspectiveCamera, Color, FogExp2, Vector2, Vector3, Group,
    HemisphereLight, DirectionalLight, PointLight, Mesh, InstancedMesh, Object3D, Points,
    PlaneGeometry, SphereGeometry, ConeGeometry, CylinderGeometry, BoxGeometry, BufferGeometry,
    BufferAttribute, MeshStandardMaterial, MeshBasicMaterial, ShaderMaterial, AdditiveBlending,
    NormalBlending, BackSide, DoubleSide, SRGBColorSpace, ACESFilmicToneMapping, MathUtils
} from '../assets/vendor/three.min.js'

const canvas=document.getElementById('winter3d')
const hero=canvas?.dataset.variant==='hero'
const reduced=matchMedia('(prefers-reduced-motion: reduce)')

// Palettes per illustrated scene. Values are blended, never swapped, when the scene changes.
const PALETTES={
    Snowfall:{skyTop:'#08142f',skyLow:'#3d6fa8',fog:'#1b355a',ground:'#dbe9f7',aurora:.22,warm:.25,moon:'#cfe2ff'},
    Aurora:{skyTop:'#050a24',skyLow:'#173f5c',fog:'#10263d',ground:'#bcd6ea',aurora:1,warm:.15,moon:'#b8fff0'},
    'Gift Glow':{skyTop:'#1c0920',skyLow:'#6b2a3a',fog:'#2d1424',ground:'#f1dfe6',aurora:.12,warm:1,moon:'#ffd9b0'}
}

function start(){
    const renderer=new WebGLRenderer({canvas,antialias:true,powerPreference:'low-power'})
    renderer.setPixelRatio(Math.min(devicePixelRatio,hero?1.75:1.25))
    renderer.outputColorSpace=SRGBColorSpace
    renderer.toneMapping=ACESFilmicToneMapping
    renderer.toneMappingExposure=1.05
    const scene=new Scene()
    const camera=new PerspectiveCamera(hero?52:46,1,.1,400)
    const base=new Vector3(0,hero?6.5:7.5,hero?26:30)
    camera.position.copy(base)
    scene.fog=new FogExp2('#1b355a',hero?.018:.022)
    const palette={}
    for(const [k,v] of Object.entries(PALETTES.Snowfall))palette[k]=typeof v==='string'?new Color(v):v
    let target=PALETTES[document.body.dataset.scene]||PALETTES.Snowfall

    // Sky dome: vertical gradient plus a faint horizon glow.
    const skyUniforms={top:{value:new Color()},low:{value:new Color()},warm:{value:0}}
    const sky=new Mesh(new SphereGeometry(200,32,16),new ShaderMaterial({
        side:BackSide,depthWrite:false,uniforms:skyUniforms,
        vertexShader:'varying vec3 p;void main(){p=normalize(position);gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.);}',
        fragmentShader:`uniform vec3 top,low;uniform float warm;varying vec3 p;
            void main(){float h=clamp(p.y*1.6+.08,0.,1.);vec3 c=mix(low,top,pow(h,.7));
            c+=vec3(1.,.55,.25)*warm*.22*exp(-abs(p.y)*9.);gl_FragColor=vec4(c,1.);}`
    }))
    scene.add(sky)

    // Stars: static points high in the dome.
    const starGeo=new BufferGeometry(),stars=new Float32Array(1400*3)
    for(let i=0;i<1400;i++){
        const t=Math.random()*Math.PI*2,y=Math.random()*.85+.12,r=Math.sqrt(1-y*y)*180
        stars.set([Math.cos(t)*r,y*180,Math.sin(t)*r],i*3)
    }
    starGeo.setAttribute('position',new BufferAttribute(stars,3))
    const starUniforms={time:{value:0}}
    scene.add(new Points(starGeo,new ShaderMaterial({transparent:true,depthWrite:false,uniforms:starUniforms,
        vertexShader:'uniform float time;varying float a;void main(){a=.55+.45*sin(time*1.7+position.x*.31+position.z*.17);gl_PointSize=1.6+a;gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.);}',
        fragmentShader:'varying float a;void main(){gl_FragColor=vec4(vec3(1.),a*.8);}'})))

    // Aurora: two curtain ribbons bent in the vertex shader, additive light in the fragment.
    const auroraUniforms={time:{value:0},strength:{value:.35}}
    const auroraMat=new ShaderMaterial({transparent:true,depthWrite:false,blending:AdditiveBlending,side:DoubleSide,uniforms:auroraUniforms,
        vertexShader:`uniform float time;varying vec2 v;
            void main(){v=uv;vec3 p=position;float w=sin(p.x*.08+time*.35)*6.+sin(p.x*.21-time*.6)*2.;
            p.z+=w;p.y+=sin(p.x*.05+time*.2)*2.;gl_Position=projectionMatrix*modelViewMatrix*vec4(p,1.);}`,
        fragmentShader:`uniform float time,strength;varying vec2 v;
            void main(){float band=smoothstep(0.,.25,v.y)*smoothstep(1.,.35,v.y);
            float rays=.55+.45*sin(v.x*140.+time*1.3+sin(v.x*37.)*3.);
            vec3 c=mix(vec3(.15,1.,.65),vec3(.55,.3,1.),smoothstep(.35,1.,v.y));
            float edge=smoothstep(0.,.08,v.x)*smoothstep(1.,.92,v.x);
            gl_FragColor=vec4(c,band*rays*edge*strength*.55);}`})
    for(const [x,z,s] of [[-10,-95,1],[25,-120,.8]]){
        const ribbon=new Mesh(new PlaneGeometry(190,46,220,1),auroraMat)
        ribbon.position.set(x,52,z)
        ribbon.scale.setScalar(s)
        scene.add(ribbon)
    }

    // Snowy hills.
    const ground=new PlaneGeometry(320,320,140,140)
    ground.rotateX(-Math.PI/2)
    const gp=ground.attributes.position
    const height=(x,z)=>Math.sin(x*.045)*2.2+Math.cos(z*.05+x*.02)*1.8+Math.sin((x+z)*.11)*.5-Math.max(0,8-Math.hypot(x,z+4)*.6)
    for(let i=0;i<gp.count;i++)gp.setY(i,height(gp.getX(i),gp.getZ(i)))
    ground.computeVertexNormals()
    const groundMat=new MeshStandardMaterial({color:'#dbe9f7',roughness:.92,metalness:0})
    scene.add(new Mesh(ground,groundMat))

    // Fir forest: instanced cones in three tiers, kept clear of the path to the cabin.
    const tiers=[[2.6,4.2,3.4],[2.0,3.4,5.6],[1.3,2.6,7.4]]
    const forest=new Group()
    const count=hero?240:150
    const dummy=new Object3D()
    const spots=[]
    while(spots.length<count){
        const x=(Math.random()-.5)*150,z=-Math.random()*120+18
        if(Math.abs(x)<7&&z>-18)continue
        spots.push([x,z,.6+Math.random()*.9])
    }
    tiers.forEach(([r,h,y],k)=>{
        const mesh=new InstancedMesh(new ConeGeometry(r,h,7),new MeshStandardMaterial({color:k===2?'#e8f4ff':'#16484f',roughness:.85,flatShading:true}),count)
        spots.forEach(([x,z,s],i)=>{
            dummy.position.set(x,height(x,z)+y*s,z)
            dummy.scale.setScalar(s)
            dummy.rotation.y=i
            dummy.updateMatrix()
            mesh.setMatrixAt(i,dummy.matrix)
        })
        forest.add(mesh)
    })
    scene.add(forest)

    // Santa's cabin: lit windows and a warm light that breathes.
    const cabin=new Group()
    const wood=new MeshStandardMaterial({color:'#7a3b2e',roughness:.8})
    const body=new Mesh(new BoxGeometry(7,4.2,5.2),wood)
    body.position.y=2.1
    const roof=new Mesh(new CylinderGeometry(0,5.4,3.2,4,1,false,Math.PI/4),new MeshStandardMaterial({color:'#f3f8ff',roughness:.7}))
    roof.scale.set(1.08,1,.82)
    roof.position.y=5.7
    const chimney=new Mesh(new BoxGeometry(.9,2.2,.9),new MeshStandardMaterial({color:'#5a2b28'}))
    chimney.position.set(1.7,6.6,0)
    const glow=new MeshBasicMaterial({color:'#ffcf73'})
    for(const x of [-2.1,2.1]){
        const w=new Mesh(new PlaneGeometry(1.4,1.3),glow)
        w.position.set(x,2.6,2.61)
        cabin.add(w)
    }
    const door=new Mesh(new PlaneGeometry(1.3,2.3),new MeshBasicMaterial({color:'#ffb347'}))
    door.position.set(0,1.15,2.61)
    cabin.add(body,roof,chimney,door)
    const cabinX=hero?1.5:-11,cabinZ=hero?-26:-16
    cabin.position.set(cabinX,height(cabinX,cabinZ)-.2,cabinZ)
    cabin.rotation.y=hero?-.25:.35
    scene.add(cabin)
    const lamp=new PointLight('#ffb35c',40,30,1.6)
    lamp.position.set(cabinX,4,cabinZ+5)
    scene.add(lamp)

    // Gift Glow: strings of warm bulbs drifting in the dark.
    const bulbs=new BufferGeometry(),bulbPos=new Float32Array(260*3)
    for(let i=0;i<260;i++){
        const strand=i%4,t=(i/260)*Math.PI*2*3
        bulbPos.set([(i/260-.5)*120,20+strand*5+Math.sin(t*1.3)*3,-40-strand*12],i*3)
    }
    bulbs.setAttribute('position',new BufferAttribute(bulbPos,3))
    const bulbUniforms={time:{value:0},strength:{value:0}}
    scene.add(new Points(bulbs,new ShaderMaterial({transparent:true,depthWrite:false,blending:AdditiveBlending,uniforms:bulbUniforms,
        vertexShader:'uniform float time;varying float k;void main(){k=fract(position.x*.37);vec4 m=modelViewMatrix*vec4(position,1.);gl_PointSize=(9.+5.*sin(time*2.+position.x))*(60./-m.z);gl_Position=projectionMatrix*m;}',
        fragmentShader:'uniform float strength;varying float k;void main(){float d=length(gl_PointCoord-.5);vec3 c=k<.33?vec3(1.,.75,.3):k<.66?vec3(1.,.35,.4):vec3(.5,1.,.7);gl_FragColor=vec4(c,strength*smoothstep(.5,0.,d));}'})))

    const hemi=new HemisphereLight('#bcd7ff','#2a3550',1.2)
    const moon=new DirectionalLight('#cfe2ff',1.4)
    moon.position.set(-30,40,20)
    scene.add(hemi,moon)

    // Snowfall, animated entirely on the GPU: each flake wraps inside a box around the camera.
    const FLAKES=hero?7000:3200
    const snowGeo=new BufferGeometry(),seed=new Float32Array(FLAKES*4)
    for(let i=0;i<FLAKES;i++)seed.set([Math.random(),Math.random(),Math.random(),Math.random()],i*4)
    snowGeo.setAttribute('position',new BufferAttribute(new Float32Array(FLAKES*3),3))
    snowGeo.setAttribute('seed',new BufferAttribute(seed,4))
    const snowUniforms={time:{value:0},wind:{value:0},box:{value:new Vector3(90,46,70)},origin:{value:new Vector3()}}
    const snow=new Points(snowGeo,new ShaderMaterial({transparent:true,depthWrite:false,uniforms:snowUniforms,
        vertexShader:`uniform float time,wind;uniform vec3 box,origin;attribute vec4 seed;varying float a;
            void main(){float speed=1.2+seed.w*2.4;
            vec3 p=vec3(seed.x*box.x,seed.y*box.y,seed.z*box.z);
            p.y-=time*speed;p.x+=time*(wind+.6*seed.w)+sin(time*.9+seed.z*40.)*1.4;
            p=mod(p,box)-box*.5;p+=origin;
            vec4 m=modelViewMatrix*vec4(p,1.);a=smoothstep(70.,8.,-m.z)*(.45+.55*seed.w);
            gl_PointSize=(1.4+seed.w*3.2)*(42./-m.z);gl_Position=projectionMatrix*m;}`,
        fragmentShader:'varying float a;void main(){float d=length(gl_PointCoord-.5);gl_FragColor=vec4(vec3(1.),a*smoothstep(.5,.05,d));}'}))
    snow.frustumCulled=false
    scene.add(snow)

    // Celebration burst: sparks thrown from the middle of the view, falling under gravity.
    const SPARKS=700
    const burstGeo=new BufferGeometry()
    burstGeo.setAttribute('position',new BufferAttribute(new Float32Array(SPARKS*3),3))
    const vel=new Float32Array(SPARKS*3),hue=new Float32Array(SPARKS)
    burstGeo.setAttribute('hue',new BufferAttribute(hue,1))
    const burstUniforms={life:{value:0}}
    const burst=new Points(burstGeo,new ShaderMaterial({transparent:true,depthWrite:false,blending:AdditiveBlending,uniforms:burstUniforms,
        vertexShader:'attribute float hue;uniform float life;varying float h;void main(){h=hue;vec4 m=modelViewMatrix*vec4(position,1.);gl_PointSize=(3.+4.*life)*(30./-m.z);gl_Position=projectionMatrix*m;}',
        fragmentShader:'uniform float life;varying float h;void main(){float d=length(gl_PointCoord-.5);vec3 c=h<.33?vec3(1.,.86,.45):h<.66?vec3(.55,1.,.85):vec3(1.,.55,.75);gl_FragColor=vec4(c,life*smoothstep(.5,0.,d));}'}))
    burst.visible=false
    burst.frustumCulled=false
    scene.add(burst)
    function fireBurst(){
        const p=burstGeo.attributes.position.array
        const center=camera.position.clone().add(new Vector3(0,-1,-14).applyQuaternion(camera.quaternion))
        for(let i=0;i<SPARKS;i++){
            const t=Math.random()*Math.PI*2,u=Math.random()*2-1,s=6+Math.random()*10,r=Math.sqrt(1-u*u)
            p.set([center.x,center.y,center.z],i*3)
            vel.set([Math.cos(t)*r*s,u*s+6,Math.sin(t)*r*s],i*3)
            hue[i]=Math.random()
        }
        burstGeo.attributes.position.needsUpdate=true
        burstGeo.attributes.hue.needsUpdate=true
        burstUniforms.life.value=1
        burst.visible=true
        wake()
    }

    // Pointer parallax (desktop) and gentle scroll dolly (hero).
    const pointer=new Vector2(),eased=new Vector2()
    addEventListener('pointermove',e=>{
        if(e.pointerType!=='mouse')return
        pointer.set(e.clientX/innerWidth*2-1,e.clientY/innerHeight*2-1)
    },{passive:true})

    function resize(){
        const w=canvas.clientWidth,h=canvas.clientHeight
        renderer.setSize(w,h,false)
        camera.aspect=w/h
        camera.updateProjectionMatrix()
    }
    new ResizeObserver(resize).observe(canvas)
    resize()

    const motionOn=()=>!reduced.matches&&document.body.dataset.motion!=='off'
    let last=performance.now(),clock=0,raf=0
    function frame(now){
        raf=0
        const dt=Math.min(.05,(now-last)/1000)
        last=now
        const moving=motionOn()
        if(moving)clock+=dt
        // Blend palette toward the current scene.
        const k=moving?1-Math.pow(.02,dt):1
        for(const key of ['skyTop','skyLow','fog','ground','moon'])palette[key].lerp(new Color(target[key]),k)
        for(const key of ['aurora','warm'])palette[key]+=(target[key]-palette[key])*k
        skyUniforms.top.value.copy(palette.skyTop)
        skyUniforms.low.value.copy(palette.skyLow)
        skyUniforms.warm.value=palette.warm
        scene.fog.color.copy(palette.fog)
        groundMat.color.copy(palette.ground)
        moon.color.copy(palette.moon)
        auroraUniforms.strength.value=palette.aurora
        bulbUniforms.strength.value=palette.warm
        lamp.intensity=(30+palette.warm*30)*(moving?1+Math.sin(clock*7)*.06+Math.sin(clock*13)*.04:1)
        for(const u of [auroraUniforms,bulbUniforms,snowUniforms,starUniforms])u.time.value=clock
        snowUniforms.wind.value=Math.sin(clock*.13)*1.5+.4
        snowUniforms.origin.value.set(camera.position.x,camera.position.y-6,camera.position.z-30)
        // Camera: slow drift, pointer parallax, scroll dolly.
        eased.lerp(pointer,moving?1-Math.pow(.05,dt):1)
        const scroll=hero?Math.min(1,scrollY/innerHeight):0
        camera.position.set(base.x+eased.x*3+Math.sin(clock*.07)*1.5,base.y-eased.y*1.2+scroll*2,base.z-scroll*8)
        camera.lookAt(0,hero?4:5,-25)
        if(burst.visible){
            const p=burstGeo.attributes.position.array
            for(let i=0;i<SPARKS;i++){
                vel[i*3+1]-=14*dt
                for(let j=0;j<3;j++){vel[i*3+j]*=1-dt*.9;p[i*3+j]+=vel[i*3+j]*dt}
            }
            burstGeo.attributes.position.needsUpdate=true
            burstUniforms.life.value-=dt*.45
            if(burstUniforms.life.value<=0)burst.visible=false
        }
        renderer.render(scene,camera)
        if((moving||burst.visible)&&!document.hidden)raf=requestAnimationFrame(frame)
    }
    function wake(){
        if(!raf){last=performance.now();raf=requestAnimationFrame(frame)}
    }
    document.addEventListener('visibilitychange',wake)
    reduced.addEventListener('change',wake)
    new MutationObserver(()=>{
        target=PALETTES[document.body.dataset.scene]||target
        wake()
    }).observe(document.body,{attributes:true,attributeFilter:['data-motion','data-scene']})
    wake()
    canvas.classList.add('ready')
    return {
        setScene(mode){target=PALETTES[mode]||PALETTES.Snowfall;wake()},
        burst(){if(motionOn())fireBurst()},
        wake
    }
}

try{
    if(canvas)window.winterScene=start()
}catch(e){
    // No WebGL (old device, disabled GPU): keep the CSS gradient backdrop.
    document.body.classList.add('no-webgl')
}
