import sys
def svg(fondo, trazo, tam=1024, conFondo=True, opac=1.0):
    # Ondas NFC: punto + tres arcos, centrados
    s=tam
    sw=s*0.075
    cx=s*0.30; cy=s*0.5
    partes=[]
    if conFondo:
        partes.append(f'<rect x="{s*0.02}" y="{s*0.02}" width="{s*0.96}" height="{s*0.96}" rx="{s*0.22}" fill="{fondo}"/>')
    partes.append(f'<circle cx="{cx}" cy="{cy}" r="{s*0.065}" fill="{trazo}" opacity="{opac}"/>')
    for r in (0.20,0.34,0.48):
        R=s*r
        import math
        a=math.radians(48)
        x1=cx+R*math.cos(-a); y1=cy+R*math.sin(-a)
        x2=cx+R*math.cos(a); y2=cy+R*math.sin(a)
        partes.append(f'<path d="M {x1:.1f} {y1:.1f} A {R:.1f} {R:.1f} 0 0 1 {x2:.1f} {y2:.1f}" fill="none" stroke="{trazo}" stroke-width="{sw:.1f}" stroke-linecap="round" opacity="{opac}"/>')
    return f'<svg xmlns="http://www.w3.org/2000/svg" width="{s}" height="{s}" viewBox="0 0 {s} {s}">'+''.join(partes)+'</svg>'
open('app.svg','w').write(svg('#2058E1','#ffffff'))
open('gris.svg','w').write(svg('#8A8F98','#ffffff'))
open('mac.svg','w').write(svg(None,'#000000',conFondo=False))
open('mac-pausa.svg','w').write(svg(None,'#000000',conFondo=False,opac=0.35))
