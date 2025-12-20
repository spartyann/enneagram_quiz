<template>

	<div v-for="(q, iq) in questions">
		<question :question="q" :responses="responses" @answer="setResponse"></question>
	</div>

	<div class="card">
		<div class="card-body">
			<h5 class="card-title"><b>Résultats</b></h5>
		
			<p>
				Ennéatype: <span class="badge bg-primary">{{ result.type.type}} </span> Aile: <span class="badge bg-primary">{{ result.type.wing}} </span>
			</p>
			<div>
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
			</div>
		</div>
	</div>

	<pre class="d-none">
		{{ JSON.stringify(result, null, 4) }}
	</pre>

</template>

<script>

const { loadModule } = window['vue3-sfc-loader'];

export default {
	
	components: {
		'question': Vue.defineAsyncComponent( () => loadModule('./assets/js/question.vue?v=' + ENNEAGRAM_TEST_VERSION, vueLoaderOptions_enneagram_test) ),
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

			let typesScores = Object.values(scores.types).sort((a,b) => {
				if (parseInt(a)<parseInt(b)) return -1;
				if (parseInt(a)>parseInt(b)) return 1;
				return 0;
			}).reverse();
			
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
						"fr": "J'ai tendance à remarquer ce qui ne va pas ou ce qui pourrait être amélioré dans une situation."
					},
					"score_for": 1,
					"indexOriginal": 0,
					"index": 40
				},
				{
					"id": "q2",
					"question": {
						"fr": "Je me fixe des normes élevées et je peux être mon propre critique le plus sévère."
					},
					"score_for": 1,
					"indexOriginal": 1,
					"index": 6
				},
				{
					"id": "q3",
					"question": {
						"fr": "J'ai un sens aigu du devoir et des responsabilités."
					},
					"score_for": 1,
					"indexOriginal": 2,
					"index": 70
				},
				{
					"id": "q4",
					"question": {
						"fr": "Je suis organisé et j'apprécie l'ordre et la structure."
					},
					"score_for": 1,
					"indexOriginal": 3,
					"index": 59
				},
				{
					"id": "q5",
					"question": {
						"fr": "J'ai souvent l'impression que je dois corriger ce qui ne va pas."
					},
					"score_for": 1,
					"indexOriginal": 4,
					"index": 17
				},
				{
					"id": "q6",
					"question": {
						"fr": "Je travaille dur pour m'améliorer et éviter de faire des erreurs."
					},
					"score_for": 1,
					"indexOriginal": 5,
					"index": 65
				},
				{
					"id": "q7",
					"question": {
						"fr": "J'éprouve parfois du ressentiment lorsque les autres ne répondent pas à mes exigences."
					},
					"score_for": 1,
					"indexOriginal": 6,
					"index": 19
				},
				{
					"id": "q8",
					"question": {
						"fr": "J'ai une approche rationnelle et fondée sur des principes dans ma vie."
					},
					"score_for": 1,
					"indexOriginal": 7,
					"index": 30
				},
				{
					"id": "q9",
					"question": {
						"fr": "J'ai une forte voix intérieure qui juge mes actions."
					},
					"score_for": 1,
					"indexOriginal": 8,
					"index": 14
				},
				{
					"id": "q10",
					"question": {
						"fr": "Je suis très sensible aux besoins et aux sentiments des autres."
					},
					"score_for": 2,
					"indexOriginal": 9,
					"index": 62
				},
				{
					"id": "q11",
					"question": {
						"fr": "J'éprouve de la satisfaction à aider les autres et à me sentir utile."
					},
					"score_for": 2,
					"indexOriginal": 10,
					"index": 85
				},
				{
					"id": "q12",
					"question": {
						"fr": "J'ai tendance à faire passer les besoins des autres avant les miens."
					},
					"score_for": 2,
					"indexOriginal": 11,
					"index": 42
				},
				{
					"id": "q13",
					"question": {
						"fr": "Je suis chaleureux, empathique et solidaire dans mes relations."
					},
					"score_for": 2,
					"indexOriginal": 12,
					"index": 29
				},
				{
					"id": "q14",
					"question": {
						"fr": "J'ai du mal à dire non quand quelqu'un me demande de l'aide."
					},
					"score_for": 2,
					"indexOriginal": 13,
					"index": 51
				},
				{
					"id": "q15",
					"question": {
						"fr": "Je suis sensible au rejet et j'ai besoin d'être apprécié."
					},
					"score_for": 2,
					"indexOriginal": 14,
					"index": 8
				},
				{
					"id": "q16",
					"question": {
						"fr": "Je sais anticiper les besoins des autres avant même qu'ils ne les expriment."
					},
					"score_for": 2,
					"indexOriginal": 15,
					"index": 52
				},
				{
					"id": "q17",
					"question": {
						"fr": "J'ai parfois l'impression d'être pris pour acquis dans mes relations."
					},
					"score_for": 2,
					"indexOriginal": 16,
					"index": 78
				},
				{
					"id": "q18",
					"question": {
						"fr": "Je suis expressif sur le plan émotionnel et j'accorde de l'importance aux relations étroites."
					},
					"score_for": 2,
					"indexOriginal": 17,
					"index": 69
				},
				{
					"id": "q19",
					"question": {
						"fr": "Je suis axé(e) sur la réussite et l'obtention de résultats."
					},
					"score_for": 3,
					"indexOriginal": 18,
					"index": 10
				},
				{
					"id": "q20",
					"question": {
						"fr": "J'adapte mon image ou mon comportement pour réussir dans différentes situations."
					},
					"score_for": 3,
					"indexOriginal": 19,
					"index": 79
				},
				{
					"id": "q21",
					"question": {
						"fr": "Il est important pour moi d'être perçu(e) comme compétent(e) et performant(e)."
					},
					"score_for": 3,
					"indexOriginal": 20,
					"index": 72
				},
				{
					"id": "q22",
					"question": {
						"fr": "Je suis efficace, orienté(e) vers les objectifs et motivé(e)."
					},
					"score_for": 3,
					"indexOriginal": 21,
					"index": 38
				},
				{
					"id": "q23",
					"question": {
						"fr": "Je peux donner la priorité au travail plutôt qu'à mes besoins personnels ou à mes relations."
					},
					"score_for": 3,
					"indexOriginal": 22,
					"index": 0
				},
				{
					"id": "q24",
					"question": {
						"fr": "Je suis compétitif(ve) et conscient(e) de mes performances par rapport aux autres."
					},
					"score_for": 3,
					"indexOriginal": 23,
					"index": 48
				},
				{
					"id": "q25",
					"question": {
						"fr": "Je suis énergique et optimiste dans la poursuite de mes objectifs."
					},
					"score_for": 3,
					"indexOriginal": 24,
					"index": 49
				},
				{
					"id": "q26",
					"question": {
						"fr": "Je suis pragmatique et me concentre sur ce qui fonctionne plutôt que sur des théories abstraites."
					},
					"score_for": 3,
					"indexOriginal": 25,
					"index": 83
				},
				{
					"id": "q27",
					"question": {
						"fr": "Je mesure parfois ma valeur à l'aune de mes réalisations."
					},
					"score_for": 3,
					"indexOriginal": 26,
					"index": 71
				},
				{
					"id": "q28",
					"question": {
						"fr": "J'ai des émotions profondes et complexes et une vie intérieure riche."
					},
					"score_for": 4,
					"indexOriginal": 27,
					"index": 2
				},
				{
					"id": "q29",
					"question": {
						"fr": "Je suis attiré par ce qui est unique, authentique et significatif."
					},
					"score_for": 4,
					"indexOriginal": 28,
					"index": 13
				},
				{
					"id": "q30",
					"question": {
						"fr": "Je me sens parfois incompris ou j'ai l'impression qu'il manque quelque chose d'essentiel dans ma vie."
					},
					"score_for": 4,
					"indexOriginal": 29,
					"index": 33
				},
				{
					"id": "q31",
					"question": {
						"fr": "Je suis sensible à la beauté, à l'art et à la profondeur émotionnelle."
					},
					"score_for": 4,
					"indexOriginal": 30,
					"index": 86
				},
				{
					"id": "q32",
					"question": {
						"fr": "Je me compare souvent aux autres et je me trouve insuffisant ou très différent."
					},
					"score_for": 4,
					"indexOriginal": 31,
					"index": 73
				},
				{
					"id": "q33",
					"question": {
						"fr": "Je suis conscient de moi-même et introspectif quant à mon identité et mes sentiments."
					},
					"score_for": 4,
					"indexOriginal": 32,
					"index": 53
				},
				{
					"id": "q34",
					"question": {
						"fr": "Je peux être mélancolique et attiré par ce qui manque ou ce qui est perdu."
					},
					"score_for": 4,
					"indexOriginal": 33,
					"index": 39
				},
				{
					"id": "q35",
					"question": {
						"fr": "Je m'exprime de manière originale ou créative."
					},
					"score_for": 4,
					"indexOriginal": 34,
					"index": 82
				},
				{
					"id": "q36",
					"question": {
						"fr": "Je recherche des relations profondes et authentiques."
					},
					"score_for": 4,
					"indexOriginal": 35,
					"index": 27
				},
				{
					"id": "q37",
					"question": {
						"fr": "J'ai besoin de temps seul pour réfléchir et recharger mes batteries."
					},
					"score_for": 5,
					"indexOriginal": 36,
					"index": 15
				},
				{
					"id": "q38",
					"question": {
						"fr": "J'observe attentivement les situations avant de m'impliquer."
					},
					"score_for": 5,
					"indexOriginal": 37,
					"index": 61
				},
				{
					"id": "q39",
					"question": {
						"fr": "J'accorde de l'importance à la connaissance, à la compétence et à l'autonomie."
					},
					"score_for": 5,
					"indexOriginal": 38,
					"index": 66
				},
				{
					"id": "q40",
					"question": {
						"fr": "Je suis discret quant à mes pensées et mes sentiments."
					},
					"score_for": 5,
					"indexOriginal": 39,
					"index": 80
				},
				{
					"id": "q41",
					"question": {
						"fr": "Je suis intellectuellement curieux et j'aime analyser des idées complexes."
					},
					"score_for": 5,
					"indexOriginal": 40,
					"index": 47
				},
				{
					"id": "q42",
					"question": {
						"fr": "J'ai tendance à minimiser mes besoins et à économiser mon énergie et mes ressources."
					},
					"score_for": 5,
					"indexOriginal": 41,
					"index": 16
				},
				{
					"id": "q43",
					"question": {
						"fr": "Je peux me détacher de mes émotions pour réfléchir objectivement à une situation."
					},
					"score_for": 5,
					"indexOriginal": 42,
					"index": 75
				},
				{
					"id": "q44",
					"question": {
						"fr": "Je préfère être bien préparé plutôt que d'improviser."
					},
					"score_for": 5,
					"indexOriginal": 43,
					"index": 12
				},
				{
					"id": "q45",
					"question": {
						"fr": "Je me sens mal à l'aise lorsque les gens me font des demandes émotionnelles."
					},
					"score_for": 5,
					"indexOriginal": 44,
					"index": 46
				},
				{
					"id": "q46",
					"question": {
						"fr": "Je suis attentif aux problèmes et menaces potentiels dans une situation."
					},
					"score_for": 6,
					"indexOriginal": 45,
					"index": 5
				},
				{
					"id": "q47",
					"question": {
						"fr": "J'accorde de l'importance à la loyauté et à la fiabilité dans les relations."
					},
					"score_for": 6,
					"indexOriginal": 46,
					"index": 34
				},
				{
					"id": "q48",
					"question": {
						"fr": "Je peux être à la fois craintif et courageux face à des défis."
					},
					"score_for": 6,
					"indexOriginal": 47,
					"index": 55
				},
				{
					"id": "q49",
					"question": {
						"fr": "Je remets en question l'autorité et je peux être sceptique quant aux motivations des autres."
					},
					"score_for": 6,
					"indexOriginal": 48,
					"index": 36
				},
				{
					"id": "q50",
					"question": {
						"fr": "Je réfléchis à différents scénarios pour me préparer à ce qui pourrait mal tourner."
					},
					"score_for": 6,
					"indexOriginal": 49,
					"index": 3
				},
				{
					"id": "q51",
					"question": {
						"fr": "Je recherche la sécurité, des conseils et du soutien auprès de sources fiables."
					},
					"score_for": 6,
					"indexOriginal": 50,
					"index": 64
				},
				{
					"id": "q52",
					"question": {
						"fr": "Je peux être sur la défensive lorsque je me sens incertain ou anxieux."
					},
					"score_for": 6,
					"indexOriginal": 51,
					"index": 26
				},
				{
					"id": "q53",
					"question": {
						"fr": "Je suis responsable et engagé envers les groupes ou les causes auxquels je crois."
					},
					"score_for": 6,
					"indexOriginal": 52,
					"index": 1
				},
				{
					"id": "q54",
					"question": {
						"fr": "Je lutte contre le doute et je remets en question mes décisions."
					},
					"score_for": 6,
					"indexOriginal": 53,
					"index": 11
				},
				{
					"id": "q55",
					"question": {
						"fr": "Je suis enthousiaste, optimiste et j'aime vivre de nouvelles expériences."
					},
					"score_for": 7,
					"indexOriginal": 54,
					"index": 35
				},
				{
					"id": "q56",
					"question": {
						"fr": "Je préfère garder mes options ouvertes plutôt que de m'engager dans une seule voie."
					},
					"score_for": 7,
					"indexOriginal": 55,
					"index": 58
				},
				{
					"id": "q57",
					"question": {
						"fr": "Je réfléchis vite et je sais trouver le côté positif dans les situations difficiles."
					},
					"score_for": 7,
					"indexOriginal": 56,
					"index": 81
				},
				{
					"id": "q58",
					"question": {
						"fr": "J'ai tendance à éviter la douleur, les limites ou les émotions négatives."
					},
					"score_for": 7,
					"indexOriginal": 57,
					"index": 45
				},
				{
					"id": "q59",
					"question": {
						"fr": "J'ai de nombreux centres d'intérêt et j'aime planifier des activités passionnantes pour l'avenir."
					},
					"score_for": 7,
					"indexOriginal": 58,
					"index": 68
				},
				{
					"id": "q60",
					"question": {
						"fr": "Je peux devenir impatient face à des tâches répétitives ou à la routine."
					},
					"score_for": 7,
					"indexOriginal": 59,
					"index": 20
				},
				{
					"id": "q61",
					"question": {
						"fr": "Je suis engageant, charmant et j'aime faire rire les autres."
					},
					"score_for": 7,
					"indexOriginal": 60,
					"index": 32
				},
				{
					"id": "q62",
					"question": {
						"fr": "J'ai parfois du mal à me concentrer et à respecter mes engagements."
					},
					"score_for": 7,
					"indexOriginal": 61,
					"index": 23
				},
				{
					"id": "q63",
					"question": {
						"fr": "J'aspire à la liberté, à la diversité et aux expériences stimulantes."
					},
					"score_for": 7,
					"indexOriginal": 62,
					"index": 18
				},
				{
					"id": "q64",
					"question": {
						"fr": "Je prends naturellement les choses en main dans les groupes et les situations difficiles."
					},
					"score_for": 8,
					"indexOriginal": 63,
					"index": 54
				},
				{
					"id": "q65",
					"question": {
						"fr": "Je suis direct, assertif et je dis ce que les autres pourraient taire."
					},
					"score_for": 8,
					"indexOriginal": 64,
					"index": 50
				},
				{
					"id": "q66",
					"question": {
						"fr": "Je me défends et je protège les personnes vulnérables."
					},
					"score_for": 8,
					"indexOriginal": 65,
					"index": 63
				},
				{
					"id": "q67",
					"question": {
						"fr": "Je projette une image de force et évite de montrer ma vulnérabilité."
					},
					"score_for": 8,
					"indexOriginal": 66,
					"index": 76
				},
				{
					"id": "q68",
					"question": {
						"fr": "Je suis décisif et prêt à affronter directement les conflits."
					},
					"score_for": 8,
					"indexOriginal": 67,
					"index": 28
				},
				{
					"id": "q69",
					"question": {
						"fr": "Je fais confiance à mon instinct et agis avec assurance."
					},
					"score_for": 8,
					"indexOriginal": 68,
					"index": 74
				},
				{
					"id": "q70",
					"question": {
						"fr": "J'apprécie l'indépendance et peux résister au contrôle des autres."
					},
					"score_for": 8,
					"indexOriginal": 69,
					"index": 37
				},
				{
					"id": "q71",
					"question": {
						"fr": "Je peux intimider ou impressionner les autres sans le vouloir."
					},
					"score_for": 8,
					"indexOriginal": 70,
					"index": 41
				},
				{
					"id": "q72",
					"question": {
						"fr": "Je suis franc et préfère affronter la réalité telle qu'elle est."
					},
					"score_for": 8,
					"indexOriginal": 71,
					"index": 87
				},
				{
					"id": "q73",
					"question": {
						"fr": "Je recherche l'harmonie et évite les conflits autant que possible."
					},
					"score_for": 9,
					"indexOriginal": 72,
					"index": 25
				},
				{
					"id": "q74",
					"question": {
						"fr": "Je suis facile à vivre et m'adapte aux besoins et aux préférences des autres."
					},
					"score_for": 9,
					"indexOriginal": 73,
					"index": 84
				},
				{
					"id": "q75",
					"question": {
						"fr": "J'ai parfois du mal à identifier mes propres priorités ou opinions."
					},
					"score_for": 9,
					"indexOriginal": 74,
					"index": 60
				},
				{
					"id": "q76",
					"question": {
						"fr": "Je suis patient, solidaire et à l'aise avec la routine."
					},
					"score_for": 9,
					"indexOriginal": 75,
					"index": 77
				},
				{
					"id": "q77",
					"question": {
						"fr": "J'ai tendance à minimiser les problèmes et à me concentrer sur les aspects positifs."
					},
					"score_for": 9,
					"indexOriginal": 76,
					"index": 21
				},
				{
					"id": "q78",
					"question": {
						"fr": "Je peux procrastiner ou me laisser distraire de tâches importantes."
					},
					"score_for": 9,
					"indexOriginal": 77,
					"index": 88
				},
				{
					"id": "q79",
					"question": {
						"fr": "Je recherche la tranquillité d'esprit et j'évite de compliquer ma vie avec des drames."
					},
					"score_for": 9,
					"indexOriginal": 78,
					"index": 43
				},
				{
					"id": "q80",
					"question": {
						"fr": "Je suis un bon médiateur capable de voir les choses sous plusieurs angles."
					},
					"score_for": 9,
					"indexOriginal": 79,
					"index": 44
				},
				{
					"id": "q81",
					"question": {
						"fr": "Il m'arrive parfois de « déconnecter » ou de me détacher des situations inconfortables."
					},
					"score_for": 9,
					"indexOriginal": 80,
					"index": 22
				},
				/*{
					"id": "q82",
					"question": {
						"fr": "Je me concentre sur le confort physique, les besoins pratiques et la sécurité personnelle."
					},
					"score_for": "self_preservation",
					"indexOriginal": 81,
					"index": 24
				},
				{
					"id": "q83",
					"question": {
						"fr": "Je suis attentif à ma santé, à mon espace de vie et à mes ressources matérielles."
					},
					"score_for": "self_preservation",
					"indexOriginal": 82,
					"index": 31
				},
				{
					"id": "q84",
					"question": {
						"fr": "Je me prépare à d'éventuels problèmes et préfère me sentir en sécurité."
					},
					"score_for": "self_preservation",
					"indexOriginal": 83,
					"index": 67
				},
				{
					"id": "q85",
					"question": {
						"fr": "Je suis conscient de mon rôle dans les groupes et les dynamiques sociales."
					},
					"score_for": "social",
					"indexOriginal": 84,
					"index": 7
				},
				{
					"id": "q86",
					"question": {
						"fr": "Je me soucie de la communauté, de la coopération et des causes sociales."
					},
					"score_for": "social",
					"indexOriginal": 85,
					"index": 9
				},
				{
					"id": "q87",
					"question": {
						"fr": "Je suis conscient du statut, de l'appartenance et de la participation au groupe."
					},
					"score_for": "social",
					"indexOriginal": 86,
					"index": 89
				},
				{
					"id": "q88",
					"question": {
						"fr": "Je recherche des relations et des expériences intenses et individuelles."
					},
					"score_for": "sexual",
					"indexOriginal": 87,
					"index": 4
				},
				{
					"id": "q89",
					"question": {
						"fr": "Je suis attiré par l'intensité, la passion et l'engagement profond."
					},
					"score_for": "sexual",
					"indexOriginal": 88,
					"index": 56
				},
				{
					"id": "q90",
					"question": {
						"fr": "Je suis attiré par ce qui est fascinant, puissant ou magnétique."
					},
					"score_for": "sexual",
					"indexOriginal": 89,
					"index": 57
				}*/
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
