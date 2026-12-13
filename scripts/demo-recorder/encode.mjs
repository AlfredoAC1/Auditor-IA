import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const rootDir = process.cwd();
const scenesPath = path.join(rootDir, 'scripts', 'demo-recorder', 'scenes.json');
const rawDir = path.join(rootDir, 'storage', 'app', 'recordings');
const outDir = path.join(rootDir, 'public', 'media', 'walkthrough');

function resolveFfmpeg() {
    const candidates = [
        process.env.FFMPEG_PATH,
        'ffmpeg',
        path.join(process.env.LOCALAPPDATA || '', 'Microsoft', 'WinGet', 'Links', 'ffmpeg.exe'),
    ];

    const packagesDir = path.join(process.env.LOCALAPPDATA || '', 'Microsoft', 'WinGet', 'Packages');
    if (fs.existsSync(packagesDir)) {
        for (const pkg of fs.readdirSync(packagesDir)) {
            if (!pkg.startsWith('Gyan.FFmpeg')) continue;
            const pkgPath = path.join(packagesDir, pkg);
            for (const sub of fs.readdirSync(pkgPath)) {
                candidates.push(path.join(pkgPath, sub, 'bin', 'ffmpeg.exe'));
            }
        }
    }

    for (const bin of candidates) {
        if (!bin) continue;
        try {
            execFileSync(bin, ['-version'], { stdio: 'ignore' });
            return bin;
        } catch {
            // Try next candidate
        }
    }
    throw new Error('ffmpeg was not found in PATH or WinGet Packages. Install it via winget install Gyan.FFmpeg.');
}

const ffmpeg = resolveFfmpeg();
const scenes = JSON.parse(fs.readFileSync(scenesPath, 'utf8'));
fs.mkdirSync(outDir, { recursive: true });

for (const scene of scenes) {
    const input = path.join(rawDir, `${scene.key}.webm`);
    if (!fs.existsSync(input)) {
        throw new Error(`Missing raw recording ${input}. Run "npm run demo:record" first.`);
    }

    const mp4Out = path.join(outDir, `${scene.key}.mp4`);
    const webmOut = path.join(outDir, `${scene.key}.webm`);
    const posterOut = path.join(outDir, `${scene.key}.webp`);

    const commonFilters = 'fps=30,scale=1440:900:flags=lanczos';

    execFileSync(ffmpeg, [
        '-y',
        '-ss', String(scene.trimStart),
        '-i', input,
        '-t', String(scene.duration),
        '-vf', commonFilters,
        '-c:v', 'libx264',
        '-crf', '23',
        '-preset', 'slow',
        '-pix_fmt', 'yuv420p',
        '-movflags', '+faststart',
        '-an',
        mp4Out,
    ], { stdio: 'inherit' });

    execFileSync(ffmpeg, [
        '-y',
        '-ss', String(scene.trimStart),
        '-i', input,
        '-t', String(scene.duration),
        '-vf', commonFilters,
        '-c:v', 'libvpx-vp9',
        '-crf', '34',
        '-b:v', '0',
        '-row-mt', '1',
        '-an',
        webmOut,
    ], { stdio: 'inherit' });

    execFileSync(ffmpeg, [
        '-y',
        '-ss', String(scene.posterAt ?? 2.0),
        '-i', input,
        '-frames:v', '1',
        '-vf', 'scale=1440:900:flags=lanczos',
        '-quality', '84',
        posterOut,
    ], { stdio: 'inherit' });

    const mp4Kb = Math.round(fs.statSync(mp4Out).size / 1024);
    const webmKb = Math.round(fs.statSync(webmOut).size / 1024);
    const webpKb = Math.round(fs.statSync(posterOut).size / 1024);
    console.log(`${scene.key}: mp4=${mp4Kb}KB, webm=${webmKb}KB, poster=${webpKb}KB`);
}
