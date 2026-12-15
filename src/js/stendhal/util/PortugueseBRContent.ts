/* SPDX-License-Identifier: AGPL-3.0-or-later */
// Exact-match display dictionaries; unknown sentences remain original.
import { itemDescriptionsA } from "./PortugueseBRDescriptionsA";
import { itemDescriptionsB } from "./PortugueseBRDescriptionsB";
import { itemDescriptionsC } from "./PortugueseBRDescriptionsC";
import { itemDescriptionsD } from "./PortugueseBRDescriptionsD";
import { ptItem } from "./PortugueseBRItems";
import { reviewedRemainder } from "./PortugueseBRReviewed";
import { moreDialogue } from "./PortugueseBRNPCMore";
import { autoPortuguese } from "./PortugueseBRAuto";
import { regionalDialogue } from "./PortugueseBRNPCRegions";
import { semosExtraDialogue } from "./PortugueseBRNPCSemosExtra";
import { semosDialogue } from "./PortugueseBRNPCSemos";
const dialogue: Record<string,string> = {
  "Hi. I bet you've been sent here to learn about adventuring from me. First, lets see what you're made of. Go and kill a rat outside, you should be able to find one easily. Do you want to learn how to attack it, before you go? #Yes?": "Derrote um rato lá fora. Quer aprender a atacar? #Yes (sim)?",
  "Hi again, how can I #help you this time?": "Olá! Precisa de #help (ajuda)?",
  "As I say, I'm a retired adventurer, and now I teach people. Do you want me to teach you what I know? #Yes?": "Sou aventureiro aposentado. Quer aprender comigo? #Yes (sim)?",
  "My job was to guard the people of Semos from any creature that might escape from vile dungeons. I have now retired, and with all our young people away battling Blordrough's evil legions to the south, the monsters down there are getting more confident about coming to the surface. Semos will need help from people like your good self. Ask the Mayor for what task he needs doing.": "Eu protegia Semos das masmorras. Os jovens lutam contra Blordrough no sul e os monstros estão voltando. Peça uma tarefa ao prefeito.",
  "Well, back when I was a young adventurer, I clicked on my enemies to attack them. I'm sure that will work for you, too. Good luck, and come back once you are done.": "Clique no inimigo para atacar. Volte quando terminar.",
  "Fine, you seem like an intelligent type. I'm sure you'll work it out!": "Tudo bem, você parece inteligente. Tenho certeza de que vai conseguir!",
  "I see you haven't managed to kill a rat yet. Do you need me to tell you how to fight them? #Yes?": "Ainda falta derrotar um rato. Quer aprender a lutar? #Yes (sim)?",
  "You killed the rat! Now, I guess you want to explore. Do you want to know the way to Semos?": "Rato derrotado! Quer saber o caminho para Semos?",
  "Follow the path through this village to the east, and you can't miss Semos. If you go and speak to Monogenes, the old man in this picture, he will give you a map. Here's 5 money to get you started. Bye bye!": "Siga a estrada da vila para leste até Semos. Fale com Monogenes para receber um mapa. Aqui estão 5 moedas.",
  "You ran off pretty fast after coming to tell me you killed that rat! I was about to give you a little tip. Do you want it?": "Você saiu depressa depois de me contar que derrotou o rato! Eu ia lhe dar uma dica e uma gratificação. Quer receber?",
  "Hello again. Have you come to learn more from me?": "Olá de novo. Veio aprender mais comigo?",
  "Perhaps you have found Semos dungeons by now. The corridors are pretty narrow down there, so there's a trick to moving quickly and accurately. Do you like to hear it?": "As masmorras de Semos têm corredores estreitos. Quer aprender a se mover melhor?",
  "Simple, really; just click the place you want to move to. There's a lot more information than I can relate just off the top of my head... do you want to know where to read more?": "Clique no destino para andar. Quer saber onde aprender mais?",
  "Oh well, I'm sure someone else will stop by for a chat soon. Bye...": "Tudo bem, certamente alguém aparecerá para conversar em breve. Até logo...",
  "My mouth is dry, but I can't be seen to abandon this teaching room! Could you bring me some #beer from the #tavern?": "Pode trazer #beer (cerveja) da #tavern (taverna)? Não posso sair do posto.",
  "Thanks all the same, but I don't want to get too heavily into drinking; I'm still on duty, you know! I'll need my wits about me if a student shows up...": "Obrigado, mas não quero beber demais. Ainda estou de serviço! Preciso estar atento se aparecer algum aluno...",
  "Thanks! I'll be right here, waiting. And guarding, of course.": "Obrigado! Estarei aqui esperando. E fazendo a guarda, claro.",
  "Oh, well forget it then. I guess I'll just hope for it to start raining, and then stand with my mouth open.": "Ah, esqueça então. Vou torcer para chover e ficar de boca aberta.",
  "Hey, I'm still waiting for that beer, remember? Anyway, what can I do for you?": "Ei, ainda estou esperando aquela cerveja, lembra? Enfim, como posso ajudar?",
  "If you don't know where the inn is, you could ask old Monogenes; he's good with directions. Are you going to help?": "Pergunte a Monogenes onde fica a estalagem. Vai me ajudar?",
  "A bottle of cool beer from #Margaret will be more than enough. So, will you do it?": "Traga uma cerveja da #Margaret. Aceita?",
  "Margaret is the pretty maid in the tavern, of course! Quite a looker, too... heh. Will you go for me?": "Margaret trabalha na taverna. Vai lá por mim?",
  "Hey! Is that beer for me?": "Ei! Essa cerveja é para mim?",
  "Drat! You remembered that I asked you for one, right? I could really use it right now.": "Droga! Lembra que eu pedi uma cerveja? Eu bem que precisava dela agora.",
  "*glug glug* Ah! That hit the spot. Let me know if you need anything, ok?": "*glup glup* Ah! Era tudo que eu precisava. Avise se precisar de algo, certo?"
};
const quest: Record<string,string> = {
  "Meet Hayunn Naratha": "Conheça Hayunn Naratha",
  "Hayunn Naratha can teach young heroes important basics of the Stendhal world.": "Hayunn Naratha pode ensinar aos jovens heróis os fundamentos do mundo de Stendhal.",
  "Hayunn Naratha is the first guy I ever met in this world, he challenged me to kill a rat.": "Hayunn Naratha foi a primeira pessoa que conheci neste mundo. Ele me desafiou a derrotar um rato.",
  "I killed that rat, I should go back to tell him!": "Derrotei aquele rato. Devo voltar para contar a ele!",
  "I killed the rat. Hayunn will teach me more about the world now.": "Derrotei o rato. Agora Hayunn me ensinará mais sobre o mundo.",
  "Hayunn gave me a bit of money and told me to go find Monogenes in Semos City, who will give me a map.": "Hayunn me deu algumas moedas e disse para procurar Monogenes na cidade de Semos, que me dará um mapa.",
  "Hayunn told me lots of useful information about how to survive, and gave me a studded shield and some money.": "Hayunn me ensinou informações úteis para sobreviver e me deu um escudo cravejado e algumas moedas.",
  "Beer for Hayunn": "Cerveja para Hayunn",
  "Hayunn Naratha, the great warrior in Semos Guard House, wants a beer.": "Hayunn Naratha, o grande guerreiro da casa da guarda de Semos, quer uma cerveja.",
  "I have talked to Hayunn Naratha.": "Conversei com Hayunn Naratha.",
  "I do not want to make Hayunn drunk.": "Não quero embriagar Hayunn.",
  "I promised to buy him a beer from Margaret in Semos Tavern.": "Prometi comprar uma cerveja de Margaret na taverna de Semos.",
  "I have a bottle of beer.": "Tenho uma garrafa de cerveja.",
  "I gave the beer to Hayunn. He paid me 20 gold coins and I got some experience.": "Entreguei a cerveja a Hayunn. Recebi 20 moedas de ouro e um pouco de experiência."
};
const descriptions: Record<string,string> = {
  "You see a worn suit of leather armor. It will provide only minimal protection.": "Você vê uma armadura de couro desgastada. Ela oferece apenas proteção mínima.",
  "You see a wooden arrow. With a supply of arrows in one hand and a bow in the other you can attack from a distance.": "Você vê uma flecha de madeira. Com flechas em uma mão e um arco na outra, você pode atacar à distância.",
  "You see a simple pair of leather boots to give your feet some protection.": "Você vê um par simples de botas de couro que oferece alguma proteção aos pés.",
  "You see a wooden club. It won't kill much but is better than no weapon.": "Você vê uma clava de madeira. Ela não é muito poderosa, mas é melhor do que ficar sem arma.",
  "You see a flask. It's good for storing medicine.": "Você vê um frasco. É bom para guardar medicamentos.",
  "You see a hand drawn map, but no matter how you look at it, nothing on it looks familiar.": "Você vê um mapa desenhado à mão, mas por mais que o examine, nada parece familiar.",
  "You see a beer. On a hot summer day, it would taste great.": "Você vê uma cerveja. Seria ótima em um dia quente de verão.",
  "You see a bottle of fresh spring water. It's really tasty and fresh.": "Você vê uma garrafa de água fresca de nascente. É saborosa e refrescante.",
  "You see an antidote, to cure you of poison and protect you for a while.": "Você vê um antídoto que cura o envenenamento e protege você por um tempo.",
  "You see a minor potion. It's not much but may save you in a tight spot.": "Você vê uma poção menor. Não é muito, mas pode salvar você em uma situação difícil.",
  "You see a bowl of fish soup. Its contents fill you up.": "Você vê uma tigela de sopa de peixe. Ela é bem nutritiva.",
  "You see a potion. Take it to battle and you may survive longer.": "Você vê uma poção. Leve-a para a batalha e poderá sobreviver por mais tempo.",
  "You see a greater potion, invaluable in battle.": "Você vê uma poção maior, inestimável em batalha.",
  "You see a nice shiny apple.": "Você vê uma bela maçã brilhante.",
  "You see a carrot. It can be an ingredient, or you can eat it.": "Você vê uma cenoura. Pode usá-la como ingrediente ou comê-la.",
  "You see a loaf of bread. It is freshly baked and ready to eat.": "Você vê um pão recém-assado e pronto para comer.",
  "You see some cheese. Eat it and see what happens.": "Você vê um pouco de queijo. Coma e veja o que acontece.",
  "You see a piece of meat.": "Você vê um pedaço de carne.",
  "You see a leather helmet, it seems more like a hat than a defensive item.": "Você vê um capacete de couro que parece mais um chapéu do que um item de defesa.",
  "You see a studded shield. It's a little dented but seems robust enough.": "Você vê um escudo cravejado. Está um pouco amassado, mas parece resistente.",
  "You see a wooden shield. It is made of cheap wood and heavily used. However, it still seems to offer you some kind of basic protection.": "Você vê um escudo de madeira barata e bastante usado. Ainda assim, parece oferecer alguma proteção básica.",
  "You see a dagger, it is little more than decorative but you can jab pretty fast with it.": "Você vê uma adaga quase decorativa, mas com ela pode desferir golpes rápidos.",
  "You see a well kept short sword which will be easy to carry as you travel.": "Você vê uma espada curta bem conservada, fácil de carregar durante viagens.",
  "You see a sharp sword which might even be worth a little.": "Você vê uma espada afiada que talvez valha algum dinheiro.",
  "You see a wooden training sword not even useful for cutting butter. But it is light and easy to swing.": "Você vê uma espada de treino de madeira que nem corta manteiga, mas é leve e fácil de manejar.",
  "You see a bat, it will seek your blood, don't be distracted...": "Você vê um morcego. Ele procurará seu sangue; não se distraia...",
  "You see a wolf. It is wild and very hungry!": "Você vê um lobo selvagem e muito faminto!",
  "You see a small rat that seems to be extremely hungry.": "Você vê um rato pequeno que parece extremamente faminto.",
  "You see a caverat which is dirty and loves the dungeons.": "Você vê um rato de caverna sujo que adora as masmorras.",
  "You see Hayunn Naratha. Beneath his grey hair and tatty armor you see glinting clever eyes and wiry muscles.": "Você vê Hayunn Naratha. Sob os cabelos grisalhos e a armadura desgastada, percebe olhos inteligentes e músculos firmes."
};
function get(d:Record<string,string>,s:string):string { return Object.prototype.hasOwnProperty.call(d,s) ? d[s] : s; }
export function ptNPC(s:string):string {if(s.startsWith("!me ")) return s; const manual=ptQuestDialogue(ptPersonalGreeting(ptTradeDialogue(get(semosExtraDialogue,get(regionalDialogue,get(semosDialogue,get(dialogue,s))))))); return manual===s ? (Object.prototype.hasOwnProperty.call(moreDialogue,s) ? moreDialogue[s] : (Object.prototype.hasOwnProperty.call(reviewedRemainder,s) ? reviewedRemainder[s] : get(autoPortuguese,s))) : manual;}
export function ptQuest(s:string):string {return Object.prototype.hasOwnProperty.call(quest,s) ? quest[s] : Object.prototype.hasOwnProperty.call(reviewedRemainder,s) ? reviewedRemainder[s] : get(autoPortuguese,s);}
const itemDescriptions: Record<string,string> = {...descriptions,...itemDescriptionsA,...itemDescriptionsB,...itemDescriptionsC,...itemDescriptionsD};
const descriptionKeys = Object.keys(itemDescriptions).sort((a,b)=>b.length-a.length);
// Translate only known display strings, leaving numeric values, IDs and protocol untouched.
export function ptDescription(s:string):string {
 if (typeof s !== "string") return s;
 const plain = s.replace(/§'([^']+)'/g, "$1");
 let translated: string|undefined;
 let tail = "";
 for (const key of descriptionKeys) {
  if (plain === key || plain.startsWith(key+" Stats are (") || plain.startsWith(key+" It is a special reward for ")) {
   translated = itemDescriptions[key]; tail = plain.slice(key.length); break;
  }
 }
 if (translated === undefined) {
  const match = /^You see (?:a |an |some |the )?§'([^']+)'\.(?= Stats are \(| It is a special reward for |$)/.exec(s);
  if (match) {
   const name = ptItem(match[1]);
   if (name !== match[1]) {
    translated = "Você vê: §'" + name + "'."; tail = s.slice(match[0].length);
   }
  }
 }
 if (translated === undefined) return s;
 tail = tail.replace(/ It is a special reward for (.*?), and cannot be used by others\./, " É uma recompensa especial para $1 e não pode ser usada por outras pessoas.");
 tail = tail.replace(/ Stats are \(([^)]*)\)\./g, (_full, stats: string) => {
  const terms: Record<string,string> = {"ATK":"ATQ","DEF":"DEF","RATK":"ATQ DIST","RATE":"VELOCIDADE","HP":"VIDA","FREQUENCY":"FREQUÊNCIA","REGEN":"REGEN","RANGE":"ALCANCE","LIFESTEAL":"ROUBO DE VIDA","ACCURACY-BONUS":"BÔNUS DE PRECISÃO","MIN-LEVEL":"NÍVEL MÍNIMO","LIFE-SUPPORT":"SUPORTE DE VIDA"};
  return " Atributos (" + stats.replace(/\b(ATK|DEF|RATK|RATE|HP|FREQUENCY|REGEN|RANGE|LIFESTEAL|ACCURACY-BONUS|MIN-LEVEL|LIFE-SUPPORT):/g, (_m,k)=>terms[k]+":") + ").";
 });
 return translated+tail;
}
const keywords: Record<string,string> = {hello:"Olá",hi:"Oi",bye:"Tchau",goodbye:"Até logo",yes:"Sim",no:"Não",help:"Ajuda",job:"Profissão",quest:"Missão",task:"Tarefa",offer:"Ofertas",buy:"Comprar",sell:"Vender",beer:"Cerveja",tavern:"Taverna",heal:"Curar",map:"Mapa",trade:"Negociar",patronage:"Patrocínio",building:"Prédio",buildings:"Prédios",postman:"Carteiro",name:"Nome",food:"Comida",bank:"Banco"};
export function ptKeyword(s:string):string { const suffix=s.endsWith("...")?"...":""; const key=(suffix?s.slice(0,-3):s).trim().toLowerCase(); const label=keywords[key] ?? (suffix?s.slice(0,-3):s).trim(); return label+suffix; }

// Only complete, known NPC response formats are localized. Preserve quantities and prices.
const commerceDialogue: Record<string,string> = {
  "Sorry, but I just can't trust you. You look too dangerous to deal with. Please go away.": "Desculpe, não posso confiar em você. Parece perigoso demais para negociar. Por favor, vá embora.",
  "Sorry, I cannot heal you because you are way too strong for my limited powers.": "Desculpe, não posso curar você, pois é forte demais para meus poderes limitados.",
  "Sorry, but you have a bad aura, so that I am unable to heal you right now.": "Desculpe, sua aura está negativa, então não posso curar você agora.",
  "There, you are healed. How else may I help you?": "Pronto, você está curado. Em que mais posso ajudar?",
  "I'm sorry, but it looks like you can't afford it.": "Desculpe, mas parece que você não pode pagar.",
  "You haven't fetched your last order yet.": "Você ainda não retirou seu último pedido.",
  "Ok, how else may I help you?": "Tudo bem, em que mais posso ajudar?"
};
function tradeItemLabel(item:string):string {
 const name=ptItem(item);
 return name===item ? item : item+" ("+name+")";
}
function ptTradeDialogue(s:string):string {
 const exact=get(commerceDialogue,s);
 if(exact!==s) return exact;
 let m=/^(?:A|An|a|an) (.+) will cost (\d+)\. Do you want to buy it\?$/.exec(s);
 if(m) return tradeItemLabel(m[1])+" custará "+m[2]+" moedas. Quer comprar?";
 m=/^(\d+) (.+) will cost (\d+)\. Do you want to buy (?:it|them)\?$/.exec(s);
 if(m) return "Quantidade: "+m[1]+" de "+tradeItemLabel(m[2])+". Preço: "+m[3]+" moedas. Quer comprar?";
 m=/^(?:A|An) (.+) is worth (\d+)\. Do you want to sell it\?$/.exec(s);
 if(m) return tradeItemLabel(m[1])+" vale "+m[2]+" moedas. Quer vender?";
 m=/^(\d+) (.+) are worth (\d+)\. Do you want to sell them\?$/.exec(s);
 if(m) return "Quantidade: "+m[1]+" de "+tradeItemLabel(m[2])+". Valor: "+m[3]+" moedas. Quer vender?";
 m=/^Congratulations! Here (?:is|are) your (.+)!$/.exec(s);
 if(m) return "Parabéns! Aqui está sua compra: "+tradeItemLabel(m[1])+"!";
 m=/^Sorry, but you cannot equip the (.+)\.$/.exec(s);
 if(m) return "Desculpe, você não pode equipar: "+tradeItemLabel(m[1])+".";
 m=/^Sorry, the maximum number of (.+) which I can (sell|buy) at once is 1000\.$/.exec(s);
 if(m) return "Desculpe, posso "+(m[2]==="sell"?"vender":"comprar")+" no máximo 1000 unidades de "+tradeItemLabel(m[1])+" de uma vez.";
 m=/^Sorry, how many (.+) do you want to (buy|sell)\?!$/.exec(s);
 if(m) return "Desculpe, quantas unidades de "+tradeItemLabel(m[1])+" deseja "+(m[2]==="buy"?"comprar":"vender")+"?";
 m=/^Healing costs (\d+)\. Do you have that much\?$/.exec(s);
 if(m) return "A cura custa "+m[1]+" moedas. Você tem esse valor?";
 m=/^Healing someone of your abilities costs (\d+) money\. Do you have that much\?$/.exec(s);
 if(m) return "Curar alguém com suas habilidades custa "+m[1]+" moedas. Você tem esse valor?";
 return s;
}

function ptPersonalGreeting(s:string):string {
 let m=/^Hi again, (.+?)\. How can I #help you this time\?$/.exec(s);
 if(m) return "Olá novamente, "+m[1]+"! Como posso ajudar (#'help') desta vez?";
 m=/^Ssshh! Come here, (.+?)! I have a #task for you\.$/.exec(s);
 if(m) return "Psiu! Venha aqui, "+m[1]+"! Tenho uma tarefa (#'task') para você.";
 m=/^Hi again, (.+?)! Thanks again, I'm feeling much better now\.$/.exec(s);
 if(m) return "Olá novamente, "+m[1]+"! Obrigado mais uma vez, estou me sentindo muito melhor.";
 m=/^Hi again, (.+?)\. I sense you have been branded with the mark of a killer\. Do you wish to have it removed\?$/.exec(s);
 if(m) return "Olá novamente, "+m[1]+". Sinto que foi marcado como assassino. Deseja remover essa marca?";
 m=/^Hi again, (.+?)\. How can I #help you this time\? Not that I don't already know\.\.\.$/.exec(s);
 if(m) return "Olá novamente, "+m[1]+". Como posso ajudar (#'help') desta vez? Não que eu já não saiba...";
 m=/^I awaited you, (.+?)\. How do I know your name\? Easy, I'm Io Flotto, the telepath\. Do you want me to show you the six basic elements of telepathy\?$/.exec(s);
 if(m) return "Eu estava esperando por você, "+m[1]+". Como sei seu nome? Fácil, sou Io Flotto, a telepata. Quer que eu mostre os seis elementos básicos da telepatia?";

 // Match full NPC response formats only. Captures preserve the player's name.
 m=/^Hello, ([^#\r\n]{1,80})\.$/.exec(s);
 if(m) return "Olá, "+m[1]+".";
 m=/^Hi again, ([^#\r\n]{1,80})\.$/.exec(s);
 if(m) return "Olá novamente, "+m[1]+".";
 m=/^Hi again, ([^#\r\n]{1,80})\. I hope you are here to continue the lesson in #manners\.$/.exec(s);
 if(m) return "Olá, "+m[1]+"! Vamos continuar a lição de #manners (boas maneiras)?";
 m=/^Welcome to the Wizard's Bank, ([^#\r\n]{1,80})\. Do you wish to pay to access your chest again\?$/.exec(s);
 if(m) return "Olá, "+m[1]+"! Quer pagar para acessar seu baú novamente?";
 m=/^Welcome to the Wizard's Bank, ([^#\r\n]{1,80})\. You may #leave sooner, if required\.$/.exec(s);
 if(m) return "Olá, "+m[1]+"! Se precisar sair antes, diga #leave (sair).";
 m=/^Welcome to the Wizard's Bank, ([^#\r\n]{1,80})\.$/.exec(s);
 if(m) return "Bem-vindo ao Banco dos Magos, "+m[1]+".";
 m=/^I am sorry, ([^#\r\n]{1,80}), but I cannot repair your item\.$/.exec(s);
 if(m) return "Desculpe, "+m[1]+". Não posso consertar seu item.";
 return s;
}


// Localize complete known quest messages with runtime arguments only.
// Never modify server commands, quest state, item IDs, or player input.
function ptQuestDialogue(s:string):string {
 let m=/^You are already on a quest to fetch ([^#\r\n]{1,160})\.$/.exec(s);
 if(m) return "Você já tem uma missão para buscar "+tradeItemLabel(m[1])+".";
 m=/^You are on a quest to find ([^#\r\n]{1,160})\. Would you like to look for a different item\?$/.exec(s);
 if(m) return "Sua missão é buscar "+tradeItemLabel(m[1])+". Quer procurar outro item?";
 m=/^You are on a quest to find ([^#\r\n]{1,160})\. You cannot request a new item yet\.$/.exec(s);
 if(m) return "Sua missão é buscar "+tradeItemLabel(m[1])+". Ainda não pode pedir outro item.";
 m=/^You didn't fetch ([^#\r\n]{1,160}) yet\. Go and get it and say #complete only once you're done\.$/.exec(s);
 if(m) return "Busque "+tradeItemLabel(m[1])+" e diga #complete (concluir) quando tiver o item.";
 m=/^You don't seem to have ([^#\r\n]{1,160}) with you\. Please get it and say #complete only then\.$/.exec(s);
 if(m) return "Você não tem "+tradeItemLabel(m[1])+". Busque o item e diga #complete (concluir).";
 m=/^You lost the ([^#\r\n]{1,160})\? Well, it will cost you (\d+) money\. Do you want another\?$/.exec(s);
 if(m) return "Perdeu "+tradeItemLabel(m[1])+"? Outro custa "+m[2]+" moedas. Quer comprar?";
 m=/^I am still waiting for you to bring me ([^#\r\n]{1,300})\. Do you have any of those with you\?$/.exec(s);
 if(m) return "Ainda preciso de "+tradeItemLabel(m[1])+". Trouxe algum?";
 m=/^I still need ([^#\r\n]{1,300})\. Did you bring any of those\?$/.exec(s);
 if(m) return "Ainda preciso de "+tradeItemLabel(m[1])+". Trouxe algum?";
 m=/^I need ([^#\r\n]{1,300})\. Did you bring something\?$/.exec(s);
 if(m) return "Preciso de "+tradeItemLabel(m[1])+". Trouxe algo?";
 m=/^Ados is in need of supplies\. Go fetch ([^#\r\n]{1,160}) and say #complete, once you've brought it\.$/.exec(s);
 if(m) return "Ados precisa de suprimentos. Traga "+tradeItemLabel(m[1])+" e diga #complete (concluir).";
 m=/^Great! Here is what I need: ([^#\r\n]{1,300})\.$/.exec(s);
 if(m) return "Ótimo! Preciso de: "+tradeItemLabel(m[1])+".";
 m=/^You still have to deliver a pizza to ([^#\r\n]{1,80}), and hurry!$/.exec(s);
 if(m) return "Entregue a pizza a "+m[1]+"! Depressa!";
 return s;
}
