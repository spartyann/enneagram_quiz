<template>


	<div v-if="display == 'form'">
		
		<h2>Test Enneagramme</h2>

		<p class=""><button @click="sendResponses" class="btn btn-primary">Valider</button></p>

		<div v-for="(q, iq) in questions">
			<question :question="q" :responses="responses" @answer="setResponse"></question>
		</div>

		<p><button @click="sendResponses" class="btn btn-primary">Valider</button></p>
	</div>
	<div v-if="display == 'result'">
		<p><button @click="display = 'form'" class="btn btn-primary">Retour</button></p>

		<h2>Résultats</h2>

		<p>
			Ennéatype: <span class="badge bg-primary">{{ result.type.type}} </span> Aile: <span class="badge bg-primary">{{ result.type.wing}} </span>
		</p>
		<p>
			<div>
				Résultats détaillés:
				<table class="table table-sm table-bordered" style="width: max-content">
					<!--<thead>
						<tr>
							<th>Type</th>
							<th>Aile</th>
							<th>Score</th>
						</tr>
					</thead>-->
					<tbody>
						<!--<tr v-for="(type, i) in result.type.typesOrdered">
							
							<td>
								<span class="">{{ type }}</span>
							</td>
							<td>
								<span class="">{{ result.type.typesWingOrdered[i] }}</span>
							</td>
							<td>
								{{ result.scores.types[type] }}
							</td>
						</tr>-->

						<tr>
							<th>Type</th>
							<td v-for="(type, i) in result.type.typesOrdered">
								<span class="">{{ type }}</span>
							</td>
						</tr>
						<tr>
							<th>Aile</th>
							<td v-for="(type, i) in result.type.typesOrdered">
								<span class="">{{ result.type.typesWingOrdered[i] }}</span>
							</td>
						</tr>
						<tr>
							<th>Score</th>
							<td v-for="(type, i) in result.type.typesOrdered">
								{{ result.scores.types[type] }}
							</td>
						</tr>

					</tbody>
				</table>
				
			</div>
		</p>

		<pre class="d-none">
			{{ JSON.stringify(result, null, 4) }}
		</pre>
	</div>


</template>

<script>

const { loadModule } = window['vue3-sfc-loader'];

export default {
	
	components: {
		'question': Vue.defineAsyncComponent( () => loadModule('./assets/js/question.vue?v=' + VERSION, vueLoaderOptions) ),
	},

	data() {

		// https://github.com/stevecreekmore/Enneagram/blob/main/app/Livewire/EnneagramAssessment/Assessment.php

		let responses = JSON.parse(localStorage.getItem('enneagram_responses_v1', "{}"))
		if (responses == null) responses = {}

		return {
			//authenticated : authenticated == "1",
			display: "form",
			questions: this.getQuestions(),
			responses: responses

		}
	},


	computed: {
		result(){
			let scores = this.calculateScores();

			let type = this.determineType(scores);

			return {
				scores: scores,
				type: type
			}
		}
	},


	methods:{
		setResponse(questionId, response){
			this.responses[questionId] = response

			localStorage.setItem('enneagram_responses_v1', JSON.stringify(this.responses))
		},
		
		sendResponses(){
			this.display = "result"
		},

		calculateScores() {
			let scores = {
				types: {
					1 : 0, 2 : 0, 3 : 0, 4 : 0, 5 : 0,
					6 : 0, 7 : 0, 8 : 0, 9 : 0,
				},
				instinctual: {
					self_preservation : 0,
					social : 0,
					sexual : 0,
				}
			};

			for (let question of this.questions) {
				let answer = this.responses[question.id];
                if (answer !== undefined) {
                    let scoreFor = question.score_for;
					if (Number.isInteger(scoreFor)) scores.types[scoreFor] += parseInt(answer);
					else scores.instinctual[scoreFor] += parseInt(answer);
                }
            }

            return scores;
		},

		determineType(scores){

			let typesScores = Object.values(scores.types).sort().reverse();
			
			// remove duplicate
			typesScores = typesScores.filter(function(item, pos) {
				return typesScores.indexOf(item) == pos;
			});

			let typesOrdered = [];

			for (let typeScore of typesScores) {
				for (let type in scores.types){
					if (scores.types[type] == typeScore){
						typesOrdered.push(type);
					}
				}
			}

			// Search Wing
			let primaryType = parseInt(typesOrdered[0]);

			let searchWing = (startType) => {
				startType = parseInt(startType)
				
				let possibleWings = [startType - 1, startType + 1];
				if (startType == 1) {
					possibleWings = [9, 2];
				} else if (startType == 9) {
					possibleWings = [8, 1];
				}
				
				let wingRes = null;
				let highestWingScore = -1;

				for (let possibleWing of possibleWings) {
					if (scores.types[possibleWing] > highestWingScore) {
						highestWingScore = scores.types[possibleWing];
						wingRes = possibleWing;
					}
				}

				return wingRes;
			}

			let primaryWing = searchWing(primaryType)

			let typesWingOrdered = [];

			for(let type of typesOrdered)
			{
				let wing = searchWing(type)
				typesWingOrdered.push(type + "w" + wing)
			}
			
			return {
				type: primaryType,
				typesOrdered: typesOrdered,
				typesWingOrdered: typesWingOrdered,
				wing: primaryWing
			}
		},

		getQuestions(){
			let questions = [
				{
					"id": "q1",
					"question": {
						"fr": "J'ai tendance à remarquer ce qui ne va pas ou ce qui pourrait être amélioré dans une situation.",
						"en": "I tend to notice what's wrong or could be improved in a situation."
					},
					"score_for": 1,
					"indexOriginal": 0,
					"index": 40
				},
				{
					"id": "q2",
					"question": {
						"fr": "Je me fixe des normes élevées et je peux être mon propre critique le plus sévère.",
						"en": "I hold myself to high standards and can be my own harshest critic."
					},
					"score_for": 1,
					"indexOriginal": 1,
					"index": 6
				},
				{
					"id": "q3",
					"question": {
						"fr": "J'ai un sens aigu du devoir et des responsabilités.",
						"en": "I feel a strong sense of duty and responsibility."
					},
					"score_for": 1,
					"indexOriginal": 2,
					"index": 70
				},
				{
					"id": "q4",
					"question": {
						"fr": "Je suis organisé et j'apprécie l'ordre et la structure.",
						"en": "I'm organized and appreciate order and structure."
					},
					"score_for": 1,
					"indexOriginal": 3,
					"index": 59
				},
				{
					"id": "q5",
					"question": {
						"fr": "J'ai souvent l'impression que je dois corriger ce qui ne va pas.",
						"en": "I often feel I need to correct things that are wrong."
					},
					"score_for": 1,
					"indexOriginal": 4,
					"index": 17
				},
				{
					"id": "q6",
					"question": {
						"fr": "Je travaille dur pour m'améliorer et éviter de faire des erreurs.",
						"en": "I work hard to improve myself and avoid making mistakes."
					},
					"score_for": 1,
					"indexOriginal": 5,
					"index": 65
				},
				{
					"id": "q7",
					"question": {
						"fr": "J'éprouve parfois du ressentiment lorsque les autres ne répondent pas à mes exigences.",
						"en": "I sometimes struggle with resentment when others don't meet my standards."
					},
					"score_for": 1,
					"indexOriginal": 6,
					"index": 19
				},
				{
					"id": "q8",
					"question": {
						"fr": "J'ai une approche rationnelle et fondée sur des principes dans ma vie.",
						"en": "I'm rational and principled in my approach to life."
					},
					"score_for": 1,
					"indexOriginal": 7,
					"index": 30
				},
				{
					"id": "q9",
					"question": {
						"fr": "J'ai une forte voix intérieure qui juge mes actions.",
						"en": "I have a strong inner critic that judges my actions."
					},
					"score_for": 1,
					"indexOriginal": 8,
					"index": 14
				},
				{
					"id": "q10",
					"question": {
						"fr": "Je suis très sensible aux besoins et aux sentiments des autres.",
						"en": "I'm highly attuned to other people's needs and feelings."
					},
					"score_for": 2,
					"indexOriginal": 9,
					"index": 62
				},
				{
					"id": "q11",
					"question": {
						"fr": "J'éprouve de la satisfaction à aider les autres et à me sentir utile.",
						"en": "I derive satisfaction from helping others and being needed."
					},
					"score_for": 2,
					"indexOriginal": 10,
					"index": 85
				},
				{
					"id": "q12",
					"question": {
						"fr": "J'ai tendance à faire passer les besoins des autres avant les miens.",
						"en": "I tend to put others' needs ahead of my own."
					},
					"score_for": 2,
					"indexOriginal": 11,
					"index": 42
				},
				{
					"id": "q13",
					"question": {
						"fr": "Je suis chaleureux, empathique et solidaire dans mes relations.",
						"en": "I'm warm, empathetic, and supportive in relationships."
					},
					"score_for": 2,
					"indexOriginal": 12,
					"index": 29
				},
				{
					"id": "q14",
					"question": {
						"fr": "J'ai du mal à dire non quand quelqu'un me demande de l'aide.",
						"en": "I find it hard to say no when someone asks for my help."
					},
					"score_for": 2,
					"indexOriginal": 13,
					"index": 51
				},
				{
					"id": "q15",
					"question": {
						"fr": "Je suis sensible au rejet et j'ai besoin d'être apprécié.",
						"en": "I'm sensitive to rejection and want to be appreciated."
					},
					"score_for": 2,
					"indexOriginal": 14,
					"index": 8
				},
				{
					"id": "q16",
					"question": {
						"fr": "Je sais anticiper les besoins des autres avant même qu'ils ne les expriment.",
						"en": "I'm good at anticipating what others need before they ask."
					},
					"score_for": 2,
					"indexOriginal": 15,
					"index": 52
				},
				{
					"id": "q17",
					"question": {
						"fr": "J'ai parfois l'impression d'être pris pour acquis dans mes relations.",
						"en": "I sometimes feel taken for granted in relationships."
					},
					"score_for": 2,
					"indexOriginal": 16,
					"index": 78
				},
				{
					"id": "q18",
					"question": {
						"fr": "Je suis expressif sur le plan émotionnel et j'accorde de l'importance aux relations étroites.",
						"en": "I'm emotionally expressive and value close connections."
					},
					"score_for": 2,
					"indexOriginal": 17,
					"index": 69
				},
				{
					"id": "q19",
					"question": {
						"fr": "Je suis axé(e) sur la réussite et l'obtention de résultats.",
						"en": "I'm focused on achievement and getting results."
					},
					"score_for": 3,
					"indexOriginal": 18,
					"index": 10
				},
				{
					"id": "q20",
					"question": {
						"fr": "J'adapte mon image ou mon comportement pour réussir dans différentes situations.",
						"en": "I adapt my image or behavior to be successful in different situations."
					},
					"score_for": 3,
					"indexOriginal": 19,
					"index": 79
				},
				{
					"id": "q21",
					"question": {
						"fr": "Il est important pour moi d'être perçu(e) comme compétent(e) et performant(e).",
						"en": "Being perceived as competent and successful is important to me."
					},
					"score_for": 3,
					"indexOriginal": 20,
					"index": 72
				},
				{
					"id": "q22",
					"question": {
						"fr": "Je suis efficace, orienté(e) vers les objectifs et motivé(e).",
						"en": "I'm efficient, goal-oriented, and driven."
					},
					"score_for": 3,
					"indexOriginal": 21,
					"index": 38
				},
				{
					"id": "q23",
					"question": {
						"fr": "Je peux donner la priorité au travail plutôt qu'à mes besoins personnels ou à mes relations.",
						"en": "I can prioritize work over personal needs or relationships."
					},
					"score_for": 3,
					"indexOriginal": 22,
					"index": 0
				},
				{
					"id": "q24",
					"question": {
						"fr": "Je suis compétitif(ve) et conscient(e) de mes performances par rapport aux autres.",
						"en": "I'm competitive and conscious of my performance compared to others."
					},
					"score_for": 3,
					"indexOriginal": 23,
					"index": 48
				},
				{
					"id": "q25",
					"question": {
						"fr": "Je suis énergique et optimiste dans la poursuite de mes objectifs.",
						"en": "I'm energetic and optimistic about pursuing my goals."
					},
					"score_for": 3,
					"indexOriginal": 24,
					"index": 49
				},
				{
					"id": "q26",
					"question": {
						"fr": "Je suis pragmatique et me concentre sur ce qui fonctionne plutôt que sur des théories abstraites.",
						"en": "I'm pragmatic and focused on what works rather than abstract theories."
					},
					"score_for": 3,
					"indexOriginal": 25,
					"index": 83
				},
				{
					"id": "q27",
					"question": {
						"fr": "Je mesure parfois ma valeur à l'aune de mes réalisations.",
						"en": "I sometimes measure my worth by my accomplishments."
					},
					"score_for": 3,
					"indexOriginal": 26,
					"index": 71
				},
				{
					"id": "q28",
					"question": {
						"fr": "J'ai des émotions profondes et complexes et une vie intérieure riche.",
						"en": "I have deep, complex emotions and a rich inner life."
					},
					"score_for": 4,
					"indexOriginal": 27,
					"index": 2
				},
				{
					"id": "q29",
					"question": {
						"fr": "Je suis attiré par ce qui est unique, authentique et significatif.",
						"en": "I'm drawn to what's unique, authentic, and meaningful."
					},
					"score_for": 4,
					"indexOriginal": 28,
					"index": 13
				},
				{
					"id": "q30",
					"question": {
						"fr": "Je me sens parfois incompris ou j'ai l'impression qu'il manque quelque chose d'essentiel dans ma vie.",
						"en": "I sometimes feel misunderstood or that something essential is missing in my life."
					},
					"score_for": 4,
					"indexOriginal": 29,
					"index": 33
				},
				{
					"id": "q31",
					"question": {
						"fr": "Je suis sensible à la beauté, à l'art et à la profondeur émotionnelle.",
						"en": "I'm sensitive to beauty, art, and emotional depth."
					},
					"score_for": 4,
					"indexOriginal": 30,
					"index": 86
				},
				{
					"id": "q32",
					"question": {
						"fr": "Je me compare souvent aux autres et je me trouve insuffisant ou très différent.",
						"en": "I often compare myself to others and find myself lacking or significantly different."
					},
					"score_for": 4,
					"indexOriginal": 31,
					"index": 73
				},
				{
					"id": "q33",
					"question": {
						"fr": "Je suis conscient de moi-même et introspectif quant à mon identité et mes sentiments.",
						"en": "I'm self-aware and introspective about my identity and feelings."
					},
					"score_for": 4,
					"indexOriginal": 32,
					"index": 53
				},
				{
					"id": "q34",
					"question": {
						"fr": "Je peux être mélancolique et attiré par ce qui manque ou ce qui est perdu.",
						"en": "I can be melancholic and drawn to what's missing or lost."
					},
					"score_for": 4,
					"indexOriginal": 33,
					"index": 39
				},
				{
					"id": "q35",
					"question": {
						"fr": "Je m'exprime de manière originale ou créative.",
						"en": "I express myself in original or creative ways."
					},
					"score_for": 4,
					"indexOriginal": 34,
					"index": 82
				},
				{
					"id": "q36",
					"question": {
						"fr": "Je recherche des relations profondes et authentiques.",
						"en": "I yearn for deep connection and authenticity in relationships."
					},
					"score_for": 4,
					"indexOriginal": 35,
					"index": 27
				},
				{
					"id": "q37",
					"question": {
						"fr": "J'ai besoin de temps seul pour réfléchir et recharger mes batteries.",
						"en": "I need time alone to think and recharge my energy."
					},
					"score_for": 5,
					"indexOriginal": 36,
					"index": 15
				},
				{
					"id": "q38",
					"question": {
						"fr": "J'observe attentivement les situations avant de m'impliquer.",
						"en": "I observe situations carefully before getting involved."
					},
					"score_for": 5,
					"indexOriginal": 37,
					"index": 61
				},
				{
					"id": "q39",
					"question": {
						"fr": "J'accorde de l'importance à la connaissance, à la compétence et à l'autonomie.",
						"en": "I value knowledge, competence, and self-sufficiency."
					},
					"score_for": 5,
					"indexOriginal": 38,
					"index": 66
				},
				{
					"id": "q40",
					"question": {
						"fr": "Je suis discret quant à mes pensées et mes sentiments.",
						"en": "I'm private about my thoughts and feelings."
					},
					"score_for": 5,
					"indexOriginal": 39,
					"index": 80
				},
				{
					"id": "q41",
					"question": {
						"fr": "Je suis intellectuellement curieux et j'aime analyser des idées complexes.",
						"en": "I'm intellectually curious and enjoy analyzing complex ideas."
					},
					"score_for": 5,
					"indexOriginal": 40,
					"index": 47
				},
				{
					"id": "q42",
					"question": {
						"fr": "J'ai tendance à minimiser mes besoins et à économiser mon énergie et mes ressources.",
						"en": "I tend to minimize my needs and conserve my energy and resources."
					},
					"score_for": 5,
					"indexOriginal": 41,
					"index": 16
				},
				{
					"id": "q43",
					"question": {
						"fr": "Je peux me détacher de mes émotions pour réfléchir objectivement à une situation.",
						"en": "I can detach from emotions to think objectively about situations."
					},
					"score_for": 5,
					"indexOriginal": 42,
					"index": 75
				},
				{
					"id": "q44",
					"question": {
						"fr": "Je préfère être bien préparé plutôt que d'improviser.",
						"en": "I prefer to be well-prepared rather than improvising."
					},
					"score_for": 5,
					"indexOriginal": 43,
					"index": 12
				},
				{
					"id": "q45",
					"question": {
						"fr": "Je me sens mal à l'aise lorsque les gens me font des demandes émotionnelles.",
						"en": "I feel uncomfortable when people make emotional demands of me."
					},
					"score_for": 5,
					"indexOriginal": 44,
					"index": 46
				},
				{
					"id": "q46",
					"question": {
						"fr": "Je suis attentif aux problèmes et menaces potentiels dans une situation.",
						"en": "I'm alert to potential problems and threats in situations."
					},
					"score_for": 6,
					"indexOriginal": 45,
					"index": 5
				},
				{
					"id": "q47",
					"question": {
						"fr": "J'accorde de l'importance à la loyauté et à la fiabilité dans les relations.",
						"en": "I value loyalty and reliability in relationships."
					},
					"score_for": 6,
					"indexOriginal": 46,
					"index": 34
				},
				{
					"id": "q48",
					"question": {
						"fr": "Je peux être à la fois craintif et courageux face à des défis.",
						"en": "I can be both fearful and courageous when facing challenges."
					},
					"score_for": 6,
					"indexOriginal": 47,
					"index": 55
				},
				{
					"id": "q49",
					"question": {
						"fr": "Je remets en question l'autorité et je peux être sceptique quant aux motivations des autres.",
						"en": "I question authority and can be skeptical of others' motives."
					},
					"score_for": 6,
					"indexOriginal": 48,
					"index": 36
				},
				{
					"id": "q50",
					"question": {
						"fr": "Je réfléchis à différents scénarios pour me préparer à ce qui pourrait mal tourner.",
						"en": "I think through scenarios to prepare for what might go wrong."
					},
					"score_for": 6,
					"indexOriginal": 49,
					"index": 3
				},
				{
					"id": "q51",
					"question": {
						"fr": "Je recherche la sécurité, des conseils et du soutien auprès de sources fiables.",
						"en": "I seek security, guidance, and support from trusted sources."
					},
					"score_for": 6,
					"indexOriginal": 50,
					"index": 64
				},
				{
					"id": "q52",
					"question": {
						"fr": "Je peux être sur la défensive lorsque je me sens incertain ou anxieux.",
						"en": "I can be defensive when feeling uncertain or anxious."
					},
					"score_for": 6,
					"indexOriginal": 51,
					"index": 26
				},
				{
					"id": "q53",
					"question": {
						"fr": "Je suis responsable et engagé envers les groupes ou les causes auxquels je crois.",
						"en": "I'm responsible and committed to groups or causes I believe in."
					},
					"score_for": 6,
					"indexOriginal": 52,
					"index": 1
				},
				{
					"id": "q54",
					"question": {
						"fr": "Je lutte contre le doute et je remets en question mes décisions.",
						"en": "I struggle with self-doubt and second-guessing my decisions."
					},
					"score_for": 6,
					"indexOriginal": 53,
					"index": 11
				},
				{
					"id": "q55",
					"question": {
						"fr": "Je suis enthousiaste, optimiste et j'aime vivre de nouvelles expériences.",
						"en": "I'm enthusiastic, optimistic, and enjoy new experiences."
					},
					"score_for": 7,
					"indexOriginal": 54,
					"index": 35
				},
				{
					"id": "q56",
					"question": {
						"fr": "Je préfère garder mes options ouvertes plutôt que de m'engager dans une seule voie.",
						"en": "I prefer keeping my options open rather than committing to one path."
					},
					"score_for": 7,
					"indexOriginal": 55,
					"index": 58
				},
				{
					"id": "q57",
					"question": {
						"fr": "Je réfléchis vite et je sais trouver le côté positif dans les situations difficiles.",
						"en": "I'm quick-thinking and can find the positive in difficult situations."
					},
					"score_for": 7,
					"indexOriginal": 56,
					"index": 81
				},
				{
					"id": "q58",
					"question": {
						"fr": "J'ai tendance à éviter la douleur, les limites ou les émotions négatives.",
						"en": "I tend to avoid pain, limitations, or negative emotions."
					},
					"score_for": 7,
					"indexOriginal": 57,
					"index": 45
				},
				{
					"id": "q59",
					"question": {
						"fr": "J'ai de nombreux centres d'intérêt et j'aime planifier des activités passionnantes pour l'avenir.",
						"en": "I have many interests and enjoy planning exciting future activities."
					},
					"score_for": 7,
					"indexOriginal": 58,
					"index": 68
				},
				{
					"id": "q60",
					"question": {
						"fr": "Je peux devenir impatient face à des tâches répétitives ou à la routine.",
						"en": "I can become impatient with repetitive tasks or routines."
					},
					"score_for": 7,
					"indexOriginal": 59,
					"index": 20
				},
				{
					"id": "q61",
					"question": {
						"fr": "Je suis engageant, charmant et j'aime faire rire les autres.",
						"en": "I'm engaging, charming, and enjoy making others laugh."
					},
					"score_for": 7,
					"indexOriginal": 60,
					"index": 32
				},
				{
					"id": "q62",
					"question": {
						"fr": "J'ai parfois du mal à me concentrer et à respecter mes engagements.",
						"en": "I sometimes struggle with focus and following through on commitments."
					},
					"score_for": 7,
					"indexOriginal": 61,
					"index": 23
				},
				{
					"id": "q63",
					"question": {
						"fr": "J'aspire à la liberté, à la diversité et aux expériences stimulantes.",
						"en": "I crave freedom, variety, and stimulating experiences."
					},
					"score_for": 7,
					"indexOriginal": 62,
					"index": 18
				},
				{
					"id": "q64",
					"question": {
						"fr": "Je prends naturellement les choses en main dans les groupes et les situations difficiles.",
						"en": "I naturally take charge in groups and challenging situations."
					},
					"score_for": 8,
					"indexOriginal": 63,
					"index": 54
				},
				{
					"id": "q65",
					"question": {
						"fr": "Je suis direct, assertif et je dis ce que les autres pourraient taire.",
						"en": "I'm direct, assertive, and say what others might hold back."
					},
					"score_for": 8,
					"indexOriginal": 64,
					"index": 50
				},
				{
					"id": "q66",
					"question": {
						"fr": "Je me défends et je protège les personnes vulnérables.",
						"en": "I stand up for myself and protect those who are vulnerable."
					},
					"score_for": 8,
					"indexOriginal": 65,
					"index": 63
				},
				{
					"id": "q67",
					"question": {
						"fr": "Je projette une image de force et évite de montrer ma vulnérabilité.",
						"en": "I project strength and avoid showing vulnerability."
					},
					"score_for": 8,
					"indexOriginal": 66,
					"index": 76
				},
				{
					"id": "q68",
					"question": {
						"fr": "Je suis décisif et prêt à affronter directement les conflits.",
						"en": "I'm decisive and willing to confront conflict directly."
					},
					"score_for": 8,
					"indexOriginal": 67,
					"index": 28
				},
				{
					"id": "q69",
					"question": {
						"fr": "Je fais confiance à mon instinct et agis avec assurance.",
						"en": "I trust my gut instincts and act with confidence."
					},
					"score_for": 8,
					"indexOriginal": 68,
					"index": 74
				},
				{
					"id": "q70",
					"question": {
						"fr": "J'apprécie l'indépendance et peux résister au contrôle des autres.",
						"en": "I value independence and can resist being controlled by others."
					},
					"score_for": 8,
					"indexOriginal": 69,
					"index": 37
				},
				{
					"id": "q71",
					"question": {
						"fr": "Je peux intimider ou impressionner les autres sans le vouloir.",
						"en": "I can be intimidating or overwhelming to others without meaning to be."
					},
					"score_for": 8,
					"indexOriginal": 70,
					"index": 41
				},
				{
					"id": "q72",
					"question": {
						"fr": "Je suis franc et préfère affronter la réalité telle qu'elle est.",
						"en": "I'm straightforward and prefer dealing with reality as it is."
					},
					"score_for": 8,
					"indexOriginal": 71,
					"index": 87
				},
				{
					"id": "q73",
					"question": {
						"fr": "Je recherche l'harmonie et évite les conflits autant que possible.",
						"en": "I seek harmony and avoid conflict whenever possible."
					},
					"score_for": 9,
					"indexOriginal": 72,
					"index": 25
				},
				{
					"id": "q74",
					"question": {
						"fr": "Je suis facile à vivre et m'adapte aux besoins et aux préférences des autres.",
						"en": "I'm easygoing and adaptable to others' needs and preferences."
					},
					"score_for": 9,
					"indexOriginal": 73,
					"index": 84
				},
				{
					"id": "q75",
					"question": {
						"fr": "J'ai parfois du mal à identifier mes propres priorités ou opinions.",
						"en": "I sometimes have trouble identifying my own priorities or opinions."
					},
					"score_for": 9,
					"indexOriginal": 74,
					"index": 60
				},
				{
					"id": "q76",
					"question": {
						"fr": "Je suis patient, solidaire et à l'aise avec la routine.",
						"en": "I'm patient, supportive, and comfortable with routine."
					},
					"score_for": 9,
					"indexOriginal": 75,
					"index": 77
				},
				{
					"id": "q77",
					"question": {
						"fr": "J'ai tendance à minimiser les problèmes et à me concentrer sur les aspects positifs.",
						"en": "I tend to minimize problems and focus on the positive."
					},
					"score_for": 9,
					"indexOriginal": 76,
					"index": 21
				},
				{
					"id": "q78",
					"question": {
						"fr": "Je peux procrastiner ou me laisser distraire de tâches importantes.",
						"en": "I can procrastinate or get distracted from important tasks."
					},
					"score_for": 9,
					"indexOriginal": 77,
					"index": 88
				},
				{
					"id": "q79",
					"question": {
						"fr": "Je recherche la tranquillité d'esprit et j'évite de compliquer ma vie avec des drames.",
						"en": "I seek peace of mind and avoid complicating my life with drama."
					},
					"score_for": 9,
					"indexOriginal": 78,
					"index": 43
				},
				{
					"id": "q80",
					"question": {
						"fr": "Je suis un bon médiateur capable de voir les choses sous plusieurs angles.",
						"en": "I'm a good mediator who can see multiple perspectives."
					},
					"score_for": 9,
					"indexOriginal": 79,
					"index": 44
				},
				{
					"id": "q81",
					"question": {
						"fr": "Il m'arrive parfois de « déconnecter » ou de me détacher des situations inconfortables.",
						"en": "I sometimes \"tune out\" or disconnect from uncomfortable situations."
					},
					"score_for": 9,
					"indexOriginal": 80,
					"index": 22
				},
				{
					"id": "q82",
					"question": {
						"fr": "Je me concentre sur le confort physique, les besoins pratiques et la sécurité personnelle.",
						"en": "I focus on physical comfort, practical needs, and personal security."
					},
					"score_for": "self_preservation",
					"indexOriginal": 81,
					"index": 24
				},
				{
					"id": "q83",
					"question": {
						"fr": "Je suis attentif à ma santé, à mon espace de vie et à mes ressources matérielles.",
						"en": "I'm attentive to my health, living space, and material resources."
					},
					"score_for": "self_preservation",
					"indexOriginal": 82,
					"index": 31
				},
				{
					"id": "q84",
					"question": {
						"fr": "Je me prépare à d'éventuels problèmes et préfère me sentir en sécurité.",
						"en": "I prepare for potential problems and prefer to feel secure."
					},
					"score_for": "self_preservation",
					"indexOriginal": 83,
					"index": 67
				},
				{
					"id": "q85",
					"question": {
						"fr": "Je suis conscient de mon rôle dans les groupes et les dynamiques sociales.",
						"en": "I'm conscious of my role in groups and social dynamics."
					},
					"score_for": "social",
					"indexOriginal": 84,
					"index": 7
				},
				{
					"id": "q86",
					"question": {
						"fr": "Je me soucie de la communauté, de la coopération et des causes sociales.",
						"en": "I care about community, cooperation, and social causes."
					},
					"score_for": "social",
					"indexOriginal": 85,
					"index": 9
				},
				{
					"id": "q87",
					"question": {
						"fr": "Je suis conscient du statut, de l'appartenance et de la participation au groupe.",
						"en": "I'm aware of status, belonging, and group participation."
					},
					"score_for": "social",
					"indexOriginal": 86,
					"index": 89
				},
				{
					"id": "q88",
					"question": {
						"fr": "Je recherche des relations et des expériences intenses et individuelles.",
						"en": "I seek intense, one-on-one connections and experiences."
					},
					"score_for": "sexual",
					"indexOriginal": 87,
					"index": 4
				},
				{
					"id": "q89",
					"question": {
						"fr": "Je suis attiré par l'intensité, la passion et l'engagement profond.",
						"en": "I'm attracted to intensity, passion, and deep engagement."
					},
					"score_for": "sexual",
					"indexOriginal": 88,
					"index": 56
				},
				{
					"id": "q90",
					"question": {
						"fr": "Je suis attiré par ce qui est fascinant, puissant ou magnétique.",
						"en": "I'm drawn to what's compelling, powerful, or magnetic."
					},
					"score_for": "sexual",
					"indexOriginal": 89,
					"index": 57
				}
			];


			/*let shuffleArray = (array) => {
				for (var i = array.length - 1; i > 0; i--) {
					var j = Math.floor(Math.random() * (i + 1));
					var temp = array[i];
					array[i] = array[j];
					array[j] = temp;
				}
			}

			for(let i in questions)
			{
				questions[i].indexOriginal = parseInt(i);
			}

			shuffleArray(questions);

			for(let i in questions)
			{
				questions[i].index = parseInt(i);
			}

			questions = questions.sort((a,b) => {
				if (a.indexOriginal < b.indexOriginal) return -1;
				if (a.indexOriginal > b.indexOriginal) return 1;
				return 0;
			})
			*/

			questions = questions.sort((a,b) => {
				if (a.index < b.index) return -1;
				if (a.index > b.index) return 1;
				return 0;
			})

			return questions;
		}
	},
	
}

</script>
