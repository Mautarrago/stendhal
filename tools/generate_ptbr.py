#!/usr/bin/env python3
"""Generate a Brazilian Portuguese display-only dictionary from game source.
No live player data, account data, protocol fields or server logic are modified.
"""
import collections
import json
import pathlib
import re
import sys
import unicodedata

ROOT = pathlib.Path(__file__).resolve().parents[1]
UTIL = ROOT / "src/js/stendhal/util"
MAPS = ROOT / "src/games/stendhal/server/maps"
NPC = ROOT / "src/games/stendhal/server/entity/npc"
OUTPUT = UTIL / "PortugueseBRAuto.ts"
REPORT = ROOT / "doc/pt-BR-coverage.json"
# Tokenize comments and Java literals separately: never extract text from comments.
TOKEN = re.compile(r'//[^\n]*|/\*[\s\S]*?\*/|"(?:\\.|[^"\\])*"|\'(?:\\.|[^\'\\])*\'')
JOIN = re.compile(r"\s*\+\s*")
WORD = re.compile(r"[A-Za-z]+")
# Preserve exact clickable words, URLs, markup, format arguments and placeholders.
PROTECTED = re.compile(r"#https?://[^\s<>]+|#'[^']+'|#[A-Za-z0-9_/-]+|https?://[^\s<>]+|§'[^']+'|\[[A-Za-z_]+\]|<[^<>\n]+>|%[0-9$]*[a-zA-Z%]|\\[a-zA-Z]|/[a-zA-Z][a-zA-Z0-9_]*|\b\d+(?:[.,]\d+)*%?")
def decode(raw):
    try:
        return json.loads(raw)
    except ValueError:
        return None

def source_strings():
    result = collections.defaultdict(set)
    names = {"Semos", "Ados", "Faiumoni", "Or'ril", "Nalwor", "Fado", "Deniran",
             "Kalavan", "Kirdneh", "Athor", "Blordrough", "Kotoch", "Sedah",
             "Mithrilbourgh", "Kanmararn", "Madaram", "Wofol", "Stendhal"}
    paths = sorted(set(MAPS.rglob("*.java")) | set(NPC.rglob("*.java")))
    for path in paths:
        source = path.read_text(encoding="utf-8", errors="replace")
        names.update(re.findall(r'new\s+(?:SpeakerNPC|SheepBuyerSpeakerNPC)\s*\(\s*"([^"]+)"',source))
        tokens = list(TOKEN.finditer(source))
        i = 0
        while i < len(tokens):
            first = tokens[i]
            if not first.group().startswith('"'):
                i += 1
                continue
            text = decode(first.group())
            if text is None:
                i += 1
                continue
            end = first.end()
            j = i+1
            while j < len(tokens) and tokens[j].group().startswith('"') and JOIN.fullmatch(source[end:tokens[j].start()]):
                part = decode(tokens[j].group())
                if part is None:
                    break
                text += part
                end = tokens[j].end()
                j += 1
            i = j
            # Static sentences plus quest title/description return literals. Do not
            # add technical identifiers, expressions, partial fragments, or HTML.
            if not 2 <= len(text) <= 1800 or text != text.strip():
                continue
            if not re.search(r"[A-Za-z]", text) or "\x00" in text:
                continue
            context = source[max(0, first.start()-180):first.start()]
            is_title = bool(re.search(r"return\s*$", context) and re.search(r"get(?:Name|Title|Description)\s*\(",context))
            if len(WORD.findall(text)) < 2 and not re.fullmatch(r"(?:Hi|Hello|Bye|Thanks|Yes|No)[.!?]",text):
                continue
            if not (text.endswith((".", "!", "?", "...")) or is_title):
                continue
            if re.match(r"^(?:SELECT|UPDATE|INSERT|DELETE|CREATE|ALTER|DROP|ERROR|DEBUG|WARN|INFO)\b",text):
                continue
            if re.search(r"[{}]",text) or text.startswith(("<","/","http")):
                continue
            result[text].add(str(path.relative_to(ROOT)))
    return result, names

def existing():
    keys = set()
    for p in UTIL.glob("PortugueseBR*.ts"):
        if p.name == OUTPUT.name:
            continue
        for m in re.finditer(r'^\s*("(?:\\.|[^"\\])*")\s*:',p.read_text(encoding="utf-8"),re.M):
            value = decode(m.group(1))
            if isinstance(value,str):
                keys.add(value)
    return keys

def main():
    candidates, names = source_strings()
    known = existing()
    name_pattern = re.compile(r"(?<![\w])(?:"+"|".join(re.escape(x) for x in sorted(names,key=len,reverse=True) if x)+r")(?![\w])")
    mask = re.compile(PROTECTED.pattern+"|"+name_pattern.pattern)
    if "--inventory" in sys.argv:
        print(json.dumps({"candidates":len(candidates),"already_manual":len(set(candidates)&known),"files":len({p for v in candidates.values() for p in v})}))
        return
    from argostranslate import package, translate
    package.update_package_index()
    models = [m for m in package.get_available_packages() if m.from_code=="en" and m.to_code=="pb"]
    if not models:
        raise RuntimeError("Brazilian Portuguese model unavailable")
    model = models[0]
    package.install_from_path(model.download())
    langs = translate.get_installed_languages()
    en = next(x for x in langs if x.code=="en")
    br = next(x for x in langs if x.code=="pb")
    translator = en.get_translation(br)
    result, rejected = {}, {}
    pending = sorted(set(candidates)-known)
    for i, source in enumerate(pending):
        # Preserve special tokens by masking, then require every mask exactly once.
        tokens = []
        def hide(m):
            tokens.append(m.group())
            return " ZXQ"+str(len(tokens)-1).zfill(4)+"QXZ "
        masked = mask.sub(hide,source)
        try:
            translated = translator.translate(masked).strip()
        except Exception as e:
            rejected[source] = "translation_error"
            continue
        marker = re.compile(r"ZXQ\s*(\d{4})\s*QXZ",re.I)
        hits = [int(m.group(1)) for m in marker.finditer(translated)]
        if sorted(hits) != list(range(len(tokens))):
            rejected[source] = "protected_token_mismatch"
            continue
        translated = marker.sub(lambda m:tokens[int(m.group(1))],translated)
        translated = re.sub(r"[ \t]+"," ",translated).strip()
        translated = unicodedata.normalize("NFC",translated)
        # Fail closed: no unknown markup, new commands or changed numbers.
        if collections.Counter(PROTECTED.findall(source)) != collections.Counter(PROTECTED.findall(translated)):
            rejected[source]="protected_text_mismatch"
            continue
        if not translated or translated.casefold()==source.casefold() or re.search(r"ZXQ|QXZ",translated,re.I):
            rejected[source]="empty_or_unchanged"
            continue
        result[source] = translated
        if i%100 == 0:
            print(f"{i}/{len(pending)}; accepted={len(result)} rejected={len(rejected)}",flush=True)
    if not result:
        raise RuntimeError("No translations generated")
    OUTPUT.write_text("/* SPDX-License-Identifier: AGPL-3.0-or-later */\n// Automatically translated, not manually reviewed. Original source is the fallback.\nexport const autoPortuguese: Record<string,string> = "+json.dumps(result,ensure_ascii=False,indent=2)+";\n",encoding="utf-8")
    report = {"source_files":len({p for v in candidates.values() for p in v}),"static_candidates":len(candidates),"manual_matches":len(set(candidates)&known),"auto_translated":len(result),"rejected":len(rejected),"rejected_strings":rejected,"limitations":["Dynamic sentences and untranslated strings remain original.","Automatic translations require language and gameplay review."]}
    REPORT.parent.mkdir(parents=True,exist_ok=True)
    REPORT.write_text(json.dumps(report,ensure_ascii=False,indent=2)+"\n",encoding="utf-8")
    print(json.dumps({k:v for k,v in report.items() if k!="rejected_strings"},ensure_ascii=False),flush=True)
if __name__=="__main__":
    main()
