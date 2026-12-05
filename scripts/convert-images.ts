import { readdirSync, statSync, unlinkSync } from "node:fs";
import { extname, join, parse } from "node:path";

const replaceSources = process.argv.includes("--replace");
const paths = process.argv.slice(2).filter((arg) => arg !== "--replace");
const inputs: string[] = [];

function collect(path: string): void {
  const stat = statSync(path);
  if (stat.isDirectory()) {
    for (const entry of readdirSync(path)) collect(join(path, entry));
  } else if (/^\.(png|jpe?g)$/i.test(extname(path))) {
    inputs.push(path);
  }
}

for (const path of paths.length ? paths : ["public"]) collect(path);

if (!inputs.length) {
  console.log("No PNG or JPEG images found.");
  process.exit(0);
}

for (const input of inputs) {
  const output = join(parse(input).dir, `${parse(input).name}.webp`);
  const result = Bun.spawnSync([
    "ffmpeg",
    "-hide_banner",
    "-loglevel",
    "error",
    "-y",
    "-i",
    input,
    "-c:v",
    "libwebp",
    "-quality",
    "80",
    "-compression_level",
    "6",
    output,
  ]);

  if (result.exitCode !== 0) {
    try {
      unlinkSync(output);
    } catch {}
    throw new Error(`Could not convert ${input}: ${result.stderr.toString()}`);
  }

  if (replaceSources) unlinkSync(input);
  console.log(`${input} -> ${output}`);
}
