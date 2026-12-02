/** Logo de Sitael dans le menu : le logo dpo.bj, puis « Sitael · par dpo.bj ». */
export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md border border-[#BAE6FD] bg-white">
                <img src="/images/logo-dpo.png" alt="" className="size-7 object-contain" />
            </div>
            <div className="ml-1 grid flex-1 text-left leading-tight">
                <span className="truncate text-sm font-extrabold text-[#0C2A43]">Sitael</span>
                <span className="truncate font-mono text-[11px] text-[#3B5470]">par dpo.bj</span>
            </div>
        </>
    );
}